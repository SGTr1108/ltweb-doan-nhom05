<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KhuKyTucXa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KhuKyTucXaController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $khuKyTucXas = KhuKyTucXa::withCount('donHangs')
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('ma_khu', 'like', "%{$q}%")
                    ->orWhere('ten_khu', 'like', "%{$q}%");
            }))
            ->orderBy('ma_khu')
            ->paginate(12)
            ->withQueryString();

        return view('admin.khu-ky-tuc-xa.index', compact('khuKyTucXas', 'q'));
    }

    public function create(): View
    {
        return view('admin.khu-ky-tuc-xa.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['trang_thai'] = $request->boolean('trang_thai');

        KhuKyTucXa::create($data);

        return redirect()->route('admin.khu-ky-tuc-xa.index')
            ->with('success', 'Đã thêm khu ký túc xá mới.');
    }

    public function edit(KhuKyTucXa $khuKyTucXa): View
    {
        return view('admin.khu-ky-tuc-xa.edit', compact('khuKyTucXa'));
    }

    public function update(Request $request, KhuKyTucXa $khuKyTucXa): RedirectResponse
    {
        $data = $this->validatedData($request, $khuKyTucXa->id);
        $data['trang_thai'] = $request->boolean('trang_thai');

        $khuKyTucXa->update($data);

        return redirect()->route('admin.khu-ky-tuc-xa.index')
            ->with('success', 'Đã cập nhật khu ký túc xá.');
    }

    public function destroy(KhuKyTucXa $khuKyTucXa): RedirectResponse
    {
        if ($khuKyTucXa->donHangs()->exists()) {
            return back()->with('error', 'Không thể xóa khu ký túc xá đã có đơn hàng.');
        }

        $khuKyTucXa->delete();

        return redirect()->route('admin.khu-ky-tuc-xa.index')
            ->with('success', 'Đã xóa khu ký túc xá.');
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'ma_khu' => Str::upper(trim((string) $request->input('ma_khu'))),
        ]);

        return $request->validate([
            'ma_khu' => ['required', 'string', 'max:30', Rule::unique('khu_ky_tuc_xa', 'ma_khu')->ignore($ignoreId)],
            'ten_khu' => ['required', 'string', 'max:150'],
            'dia_chi' => ['required', 'string', 'max:255'],
            'phi_giao_hang' => ['required', 'integer', 'min:0'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ], [
            'ma_khu.required' => 'Vui lòng nhập mã khu.',
            'ma_khu.unique' => 'Mã khu đã tồn tại.',
            'ten_khu.required' => 'Vui lòng nhập tên khu ký túc xá.',
            'dia_chi.required' => 'Vui lòng nhập địa chỉ khu.',
            'phi_giao_hang.min' => 'Phí giao hàng không được âm.',
        ]);
    }
}
