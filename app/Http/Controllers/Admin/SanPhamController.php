<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Contracts\TonKhoServiceInterface;
use App\Enums\LoaiBienDongTonKho;
use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\BienDongTonKho;
use App\Models\DanhMuc;
use App\Models\HocPhan;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SanPhamController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $danhMucId = $request->query('danh_muc_id');
        $trangThai = $request->query('trang_thai');
        $tonThap = $request->boolean('ton_thap');

        $sanPhams = SanPham::with(['danhMuc', 'hocPhans'])
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('ten', 'like', "%{$q}%")
                    ->orWhere('ma_san_pham', 'like', "%{$q}%")
                    ->orWhere('tac_gia', 'like', "%{$q}%");
            }))
            ->when(! empty($danhMucId), fn ($query) => $query->where('danh_muc_id', (int) $danhMucId))
            ->when(! empty($trangThai), fn ($query) => $query->where('trang_thai', $trangThai))
            ->when($tonThap, fn ($query) => $query->tonKhoThap())
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $danhMucs = DanhMuc::orderBy('ten')->get();

        return view('admin.san-pham.index', compact(
            'sanPhams',
            'danhMucs',
            'q',
            'danhMucId',
            'trangThai',
            'tonThap'
        ));
    }

    public function create(): View
    {
        $danhMucs = DanhMuc::orderBy('ten')->get();
        $hocPhans = HocPhan::orderBy('ma_hoc_phan')->get();

        return view('admin.san-pham.create', compact('danhMucs', 'hocPhans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request, isCreate: true);
        $hocPhanIds = $this->uniqueHocPhanIds($data['hoc_phan_ids'] ?? []);
        $tonKhoBanDau = (int) ($data['so_luong_ton'] ?? 0);
        unset($data['hoc_phan_ids'], $data['so_luong_ton']);

        $data['slug'] = $this->uniqueSlug($data['ten']);

        if ($request->hasFile('hinh_anh')) {
            $data['hinh_anh'] = $this->storeImage($request->file('hinh_anh'));
        }

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($data, $hocPhanIds, $tonKhoBanDau, $actor): void {
            $sanPham = SanPham::create($data);
            if ($hocPhanIds !== []) {
                $sanPham->hocPhans()->sync($hocPhanIds);
            }

            if ($tonKhoBanDau > 0) {
                $this->applyStockChange(
                    $sanPham,
                    $tonKhoBanDau,
                    'Khởi tạo tồn kho khi thêm sản phẩm',
                    $actor,
                    'init_sp_'.$sanPham->id.'_'.Str::uuid(),
                    LoaiBienDongTonKho::KHOI_TAO
                );
            }
        });

        return redirect()->route('admin.san-pham.index')
            ->with('success', 'Đã thêm sản phẩm mới.');
    }

    public function edit(SanPham $sanPham): View
    {
        $sanPham->load('hocPhans', 'bienDongTonKhos');
        $danhMucs = DanhMuc::orderBy('ten')->get();
        $hocPhans = HocPhan::orderBy('ma_hoc_phan')->get();

        return view('admin.san-pham.edit', compact('sanPham', 'danhMucs', 'hocPhans'));
    }

    public function update(Request $request, SanPham $sanPham): RedirectResponse
    {
        $data = $this->validatedData($request, isCreate: false, ignoreId: $sanPham->id);
        $hocPhanIds = $this->uniqueHocPhanIds($data['hoc_phan_ids'] ?? []);
        unset($data['hoc_phan_ids']);

        $data['slug'] = $this->uniqueSlug($data['ten'], $sanPham->id);

        if ($request->hasFile('hinh_anh')) {
            $this->deleteImage($sanPham->hinh_anh);
            $data['hinh_anh'] = $this->storeImage($request->file('hinh_anh'));
        }

        DB::transaction(function () use ($sanPham, $data, $hocPhanIds): void {
            $sanPham->update($data);
            $sanPham->hocPhans()->sync($hocPhanIds);
        });

        return redirect()->route('admin.san-pham.index')
            ->with('success', "Đã cập nhật sản phẩm #{$sanPham->id}.");
    }

    public function adjustStock(Request $request, SanPham $sanPham): RedirectResponse
    {
        $validated = $request->validate([
            'so_luong_thay_doi' => ['required', 'integer', 'not_in:0', 'min:-100000', 'max:100000'],
            'ly_do' => ['required', 'string', 'max:500'],
        ], [
            'so_luong_thay_doi.required' => 'Vui lòng nhập số lượng điều chỉnh.',
            'so_luong_thay_doi.not_in' => 'Số lượng điều chỉnh phải khác 0.',
            'ly_do.required' => 'Vui lòng nhập lý do điều chỉnh tồn kho.',
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $delta = (int) $validated['so_luong_thay_doi'];
        $businessKey = 'adj_'.$sanPham->id.'_'.Str::uuid();

        if (app()->bound(TonKhoServiceInterface::class)) {
            try {
                app(TonKhoServiceInterface::class)->dieuChinh(
                    $sanPham,
                    $delta,
                    $validated['ly_do'],
                    $actor,
                    $businessKey
                );
            } catch (BusinessException $e) {
                return back()->with('error', $e->getMessage());
            }
        } else {
            if ($sanPham->so_luong_ton + $delta < 0) {
                return back()->with('error', 'Số lượng tồn kho sau điều chỉnh không được âm.');
            }

            DB::transaction(function () use ($sanPham, $delta, $validated, $actor, $businessKey): void {
                $locked = SanPham::query()->whereKey($sanPham->id)->lockForUpdate()->firstOrFail();
                if ($locked->so_luong_ton + $delta < 0) {
                    throw new \RuntimeException('Tồn kho không đủ để giảm.');
                }

                $this->applyStockChange(
                    $locked,
                    $delta,
                    $validated['ly_do'],
                    $actor,
                    $businessKey,
                    LoaiBienDongTonKho::DIEU_CHINH
                );
            });
        }

        return back()->with('success', 'Đã điều chỉnh tồn kho và ghi nhận lịch sử biến động.');
    }

    public function destroy(SanPham $sanPham): RedirectResponse
    {
        if ($sanPham->chiTietDons()->exists() || $sanPham->chiTietGioHangs()->exists()) {
            return back()->with('error', 'Không thể xóa sản phẩm đã phát sinh đơn hàng/giỏ hàng. Hãy chuyển trạng thái sang Vô hiệu hóa.');
        }

        $this->deleteImage($sanPham->hinh_anh);
        $sanPham->hocPhans()->detach();
        $sanPham->delete();

        return redirect()->route('admin.san-pham.index')
            ->with('success', 'Đã xóa sản phẩm.');
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request, bool $isCreate, ?int $ignoreId = null): array
    {
        $request->merge([
            'ma_san_pham' => Str::upper(trim((string) $request->input('ma_san_pham'))),
        ]);

        $maxKb = (int) config('bookstore.upload.max_size_kb', 2048);
        $mimes = implode(',', config('bookstore.upload.allowed_extensions', ['jpg', 'jpeg', 'png', 'webp']));

        $rules = [
            'danh_muc_id' => ['required', 'integer', 'exists:danh_muc,id'],
            'ma_san_pham' => ['required', 'string', 'max:30', Rule::unique('san_pham', 'ma_san_pham')->ignore($ignoreId)],
            'ten' => ['required', 'string', 'max:255'],
            'mo_ta' => ['nullable', 'string', 'max:5000'],
            'gia_ban' => ['required', 'integer', 'min:1'],
            'tac_gia' => ['nullable', 'string', 'max:255'],
            'nha_xuat_ban' => ['nullable', 'string', 'max:150'],
            'trang_thai' => ['required', Rule::in(['hoat_dong', 'vo_hieu_hoa'])],
            'hinh_anh' => ['nullable', 'image', "mimes:{$mimes}", "max:{$maxKb}"],
            'hoc_phan_ids' => ['nullable', 'array'],
            'hoc_phan_ids.*' => ['integer', 'exists:hoc_phan,id'],
        ];

        if ($isCreate) {
            $rules['so_luong_ton'] = ['required', 'integer', 'min:0', 'max:1000000'];
        }

        return $request->validate($rules, [
            'danh_muc_id.required' => 'Vui lòng chọn danh mục.',
            'ma_san_pham.required' => 'Vui lòng nhập mã sản phẩm.',
            'ma_san_pham.unique' => 'Mã sản phẩm đã tồn tại.',
            'ten.required' => 'Vui lòng nhập tên sản phẩm.',
            'gia_ban.min' => 'Giá bán phải lớn hơn 0.',
            'hinh_anh.image' => 'Tệp tải lên phải là hình ảnh.',
            'hinh_anh.mimes' => 'Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.',
            'hinh_anh.max' => 'Dung lượng ảnh tối đa 2MB.',
        ]);
    }

    /** @param array<int, mixed> $ids @return list<int> */
    private function uniqueHocPhanIds(array $ids): array
    {
        return array_values(array_unique(array_map('intval', $ids)));
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'san-pham';
        $slug = $base;
        $i = 2;

        while (
            SanPham::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    private function storeImage(UploadedFile $file): string
    {
        $disk = (string) config('bookstore.upload.disk', 'public');
        $dir = (string) config('bookstore.upload.directory', 'products');

        return (string) $file->store($dir, $disk);
    }

    private function deleteImage(?string $path): void
    {
        if (! $path) {
            return;
        }

        $disk = (string) config('bookstore.upload.disk', 'public');
        if (Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    private function applyStockChange(
        SanPham $sanPham,
        int $delta,
        string $reason,
        User $actor,
        string $businessKey,
        LoaiBienDongTonKho $type
    ): void {
        if (app()->bound(TonKhoServiceInterface::class) && $type === LoaiBienDongTonKho::DIEU_CHINH) {
            app(TonKhoServiceInterface::class)->dieuChinh($sanPham, $delta, $reason, $actor, $businessKey);
            return;
        }

        $before = $sanPham->so_luong_ton;
        $after = $before + $delta;

        $sanPham->so_luong_ton = $after;
        $sanPham->save();

        $log = new BienDongTonKho();
        $log->san_pham_id = $sanPham->id;
        $log->chi_tiet_don_hang_id = null;
        $log->loai_bien_dong = $type;
        $log->so_luong_thay_doi = $delta;
        $log->ton_truoc = $before;
        $log->ton_sau = $after;
        $log->ly_do = $reason;
        $log->nguoi_thuc_hien_id = $actor->id;
        $log->ma_nghiep_vu = $businessKey;
        $log->save();
    }
}