<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\LoaiGiamGia;
use App\Http\Controllers\Controller;
use App\Models\MaGiamGia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaGiamGiaController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $maGiamGias = MaGiamGia::withCount('suDungMas')
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('ma', 'like', "%{$q}%")
                    ->orWhere('ten', 'like', "%{$q}%");
            }))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.ma-giam-gia.index', compact('maGiamGias', 'q'));
    }

    public function create(): View
    {
        return view('admin.ma-giam-gia.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        MaGiamGia::create($data);

        return redirect()->route('admin.ma-giam-gia.index')
            ->with('success', 'Đã tạo mã giảm giá mới.');
    }

    public function edit(MaGiamGia $maGiamGia): View
    {
        return view('admin.ma-giam-gia.edit', compact('maGiamGia'));
    }

    public function update(Request $request, MaGiamGia $maGiamGia): RedirectResponse
    {
        $data = $this->validatedData($request, $maGiamGia->id);
        $maGiamGia->update($data);

        return redirect()->route('admin.ma-giam-gia.index')
            ->with('success', 'Đã cập nhật mã giảm giá.');
    }

    public function toggle(MaGiamGia $maGiamGia): RedirectResponse
    {
        $maGiamGia->update([
            'trang_thai' => $maGiamGia->trang_thai === 'hoat_dong' ? 'vo_hieu_hoa' : 'hoat_dong',
        ]);

        return back()->with('success', 'Đã cập nhật trạng thái mã giảm giá.');
    }

    public function destroy(MaGiamGia $maGiamGia): RedirectResponse
    {
        if ($maGiamGia->suDungMas()->exists() || $maGiamGia->donHangMaGiamGias()->exists()) {
            return back()->with('error', 'Mã giảm giá đã có lịch sử sử dụng. Hãy vô hiệu hóa thay vì xóa.');
        }

        $maGiamGia->delete();

        return redirect()->route('admin.ma-giam-gia.index')
            ->with('success', 'Đã xóa mã giảm giá.');
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'ma' => Str::upper(trim((string) $request->input('ma'))),
        ]);

        $type = $request->input('loai_giam_gia');
        $valueRules = ['required', 'integer', 'min:1'];
        if ($type === LoaiGiamGia::PHAN_TRAM->value) {
            $valueRules[] = 'max:100';
        }

        $data = $request->validate([
            'ma' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('ma_giam_gia', 'ma')->ignore($ignoreId)],
            'ten' => ['required', 'string', 'max:150'],
            'mo_ta' => ['nullable', 'string', 'max:2000'],
            'loai_giam_gia' => ['required', Rule::in(LoaiGiamGia::values())],
            'gia_tri' => $valueRules,
            'gia_tri_don_toi_thieu' => ['required', 'integer', 'min:0'],
            'giam_toi_da' => ['nullable', 'integer', 'min:1'],
            'gioi_han_su_dung' => ['nullable', 'integer', 'min:1'],
            'bat_dau_at' => ['required', 'date'],
            'ket_thuc_at' => ['required', 'date', 'after:bat_dau_at'],
            'trang_thai' => ['required', Rule::in(['hoat_dong', 'vo_hieu_hoa'])],
        ], [
            'ma.required' => 'Vui lòng nhập mã giảm giá.',
            'ma.regex' => 'Mã chỉ gồm chữ in hoa, số, dấu gạch ngang hoặc gạch dưới.',
            'ma.unique' => 'Mã giảm giá đã tồn tại.',
            'ten.required' => 'Vui lòng nhập tên mã giảm giá.',
            'gia_tri.max' => 'Phần trăm giảm tối đa 100%.',
            'ket_thuc_at.after' => 'Thời điểm kết thúc phải sau thời điểm bắt đầu.',
        ]);

        // Ràng buộc CSDL chk_mgg_loai_gia_tri: loại cố định bắt buộc giam_toi_da = null
        if ($data['loai_giam_gia'] === LoaiGiamGia::CO_DINH->value) {
            $data['giam_toi_da'] = null;
        }

        return $data;
    }
}
