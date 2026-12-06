<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DanhMuc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DanhMucController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $danhMucs = DanhMuc::withCount('sanPhams')
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('ten', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            }))
            ->orderBy('ten')
            ->paginate(12)
            ->withQueryString();

        return view('admin.danh-muc.index', compact('danhMucs', 'q'));
    }

    public function create(): View
    {
        return view('admin.danh-muc.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['ten']);

        DanhMuc::create($data);

        return redirect()->route('admin.danh-muc.index')
            ->with('success', 'Đã thêm danh mục mới.');
    }

    public function edit(DanhMuc $danhMuc): View
    {
        return view('admin.danh-muc.edit', compact('danhMuc'));
    }

    public function update(Request $request, DanhMuc $danhMuc): RedirectResponse
    {
        $data = $this->validatedData($request, $danhMuc->id);
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['ten'], $danhMuc->id);

        $danhMuc->update($data);

        return redirect()->route('admin.danh-muc.index')
            ->with('success', 'Đã cập nhật danh mục.');
    }

    public function destroy(DanhMuc $danhMuc): RedirectResponse
    {
        if ($danhMuc->sanPhams()->exists()) {
            return back()->with('error', 'Không thể xóa danh mục đang có sản phẩm (ràng buộc dữ liệu).');
        }

        $danhMuc->delete();

        return redirect()->route('admin.danh-muc.index')
            ->with('success', 'Đã xóa danh mục.');
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'ten' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150', Rule::unique('danh_muc', 'slug')->ignore($ignoreId)],
            'mo_ta' => ['nullable', 'string', 'max:2000'],
            'trang_thai' => ['required', Rule::in(['hoat_dong', 'vo_hieu_hoa'])],
        ], [
            'ten.required' => 'Vui lòng nhập tên danh mục.',
            'slug.unique' => 'Slug danh mục đã tồn tại.',
            'trang_thai.in' => 'Trạng thái không hợp lệ.',
        ]);
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'danh-muc';
        $slug = $base;
        $i = 2;

        while (
            DanhMuc::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
