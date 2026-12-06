<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HocPhan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HocPhanController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $hocPhans = HocPhan::withCount('sanPhams')
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('ma_hoc_phan', 'like', "%{$q}%")
                    ->orWhere('ten', 'like', "%{$q}%");
            }))
            ->orderBy('ma_hoc_phan')
            ->paginate(12)
            ->withQueryString();

        return view('admin.hoc-phan.index', compact('hocPhans', 'q'));
    }

    public function create(): View
    {
        return view('admin.hoc-phan.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        HocPhan::create($data);

        return redirect()->route('admin.hoc-phan.index')
            ->with('success', 'Đã thêm học phần mới.');
    }

    public function edit(HocPhan $hocPhan): View
    {
        return view('admin.hoc-phan.edit', compact('hocPhan'));
    }

    public function update(Request $request, HocPhan $hocPhan): RedirectResponse
    {
        $data = $this->validatedData($request, $hocPhan->id);
        $hocPhan->update($data);

        return redirect()->route('admin.hoc-phan.index')
            ->with('success', 'Đã cập nhật học phần.');
    }

    public function destroy(HocPhan $hocPhan): RedirectResponse
    {
        if ($hocPhan->sanPhams()->exists()) {
            return back()->with('error', 'Không thể xóa học phần đang gắn với sản phẩm.');
        }

        $hocPhan->delete();

        return redirect()->route('admin.hoc-phan.index')
            ->with('success', 'Đã xóa học phần.');
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'ma_hoc_phan' => Str::upper(trim((string) $request->input('ma_hoc_phan'))),
        ]);

        return $request->validate([
            'ma_hoc_phan' => ['required', 'string', 'max:30', Rule::unique('hoc_phan', 'ma_hoc_phan')->ignore($ignoreId)],
            'ten' => ['required', 'string', 'max:150'],
            'mo_ta' => ['nullable', 'string', 'max:2000'],
            'trang_thai' => ['required', Rule::in(['hoat_dong', 'vo_hieu_hoa'])],
        ], [
            'ma_hoc_phan.required' => 'Vui lòng nhập mã học phần.',
            'ma_hoc_phan.unique' => 'Mã học phần đã tồn tại.',
            'ten.required' => 'Vui lòng nhập tên học phần.',
        ]);
    }
}
