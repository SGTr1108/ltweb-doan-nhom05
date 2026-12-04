<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $coupons = Coupon::query()
            ->when($q !== '', fn ($query) => $query->where('code', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.coupons.index', compact('coupons', 'q'));
    }

    public function create(): View
    {
        return view('admin.coupons.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCoupon($request);
        $data['is_active'] = $request->boolean('is_active');

        Coupon::create($data);

        return redirect()->route('admin.coupons.index')
            ->with('success', 'Đã tạo mã giảm giá mới.');
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.edit', compact('coupon'));
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $data = $this->validateCoupon($request, $coupon->id);
        $data['is_active'] = $request->boolean('is_active');

        $coupon->update($data);

        return redirect()->route('admin.coupons.index')
            ->with('success', 'Đã cập nhật mã giảm giá.');
    }

    public function toggle(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('success', 'Đã đổi trạng thái mã giảm giá.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        if ($coupon->orders()->exists()) {
            return back()->with('error', 'Mã giảm giá đã gắn với đơn hàng. Hãy tạm khóa thay vì xóa.');
        }

        $coupon->delete();

        return redirect()->route('admin.coupons.index')
            ->with('success', 'Đã xóa mã giảm giá.');
    }

    /** @return array<string, mixed> */
    private function validateCoupon(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'code' => Str::upper(trim((string) $request->input('code'))),
        ]);

        $type = $request->input('discount_type');
        $valueRules = ['required', 'integer'];
        if ($type === Coupon::TYPE_PERCENT) {
            $valueRules[] = 'min:1';
            $valueRules[] = 'max:100';
        } else {
            $valueRules[] = 'min:1000';
        }

        return $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', Rule::in([Coupon::TYPE_PERCENT, Coupon::TYPE_FIXED])],
            'discount_value' => $valueRules,
            'min_order_amount' => ['required', 'integer', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ], [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.regex' => 'Mã chỉ gồm chữ in hoa, số, dấu gạch ngang hoặc gạch dưới.',
            'code.unique' => 'Mã giảm giá đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên chương trình giảm giá.',
            'discount_type.in' => 'Loại giảm giá không hợp lệ.',
            'discount_value.required' => 'Vui lòng nhập giá trị giảm.',
            'discount_value.min' => $type === Coupon::TYPE_PERCENT ? 'Phần trăm giảm tối thiểu 1%.' : 'Số tiền giảm tối thiểu 1.000đ.',
            'discount_value.max' => 'Phần trăm giảm tối đa 100%.',
            'min_order_amount.min' => 'Giá trị đơn tối thiểu không được âm.',
            'expires_at.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
        ]);
    }
}
