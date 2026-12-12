<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\DonHangServiceInterface;
use App\Contracts\GioHangServiceInterface;
use App\DTOs\VerifiedGatewayResult;
use App\Enums\LoaiBienDongTonKho;
use App\Enums\LoaiGiamGia;
use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDonHang;
use App\Enums\TrangThaiGiaoDich;
use App\Enums\TrangThaiSuDungMa;
use App\Enums\TrangThaiThanhToan;
use App\Models\ChiTietGioHang;
use App\Models\DanhMuc;
use App\Models\DonHang;
use App\Models\GioHang;
use App\Models\KhuKyTucXa;
use App\Models\MaGiamGia;
use App\Models\SanPham;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $otherCustomer;
    private User $admin;
    private DanhMuc $danhMuc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->customer = $this->createUser('Sinh Viên A', 'sv.a@test.local', 'customer');
        $this->otherCustomer = $this->createUser('Sinh Viên B', 'sv.b@test.local', 'customer');
        $this->admin = $this->createUser('Admin', 'admin.cart@test.local', 'admin');

        $this->danhMuc = new DanhMuc();
        $this->danhMuc->forceFill([
            'ten' => 'Giáo trình CNTT',
            'slug' => 'giao-trinh-cntt',
            'trang_thai' => 'hoat_dong',
        ])->save();
    }

    public function test_guest_and_customer_can_manage_cart_and_ownership_is_enforced(): void
    {
        $sp = $this->createProduct('SP001', 'Cấu trúc dữ liệu và giải thuật', 100_000, 10);

        // Guest thêm vào giỏ (không trừ tồn kho)
        $this->postJson('/api/v1/gio-hang', [
            'san_pham_id' => $sp->id,
            'so_luong' => 2,
        ])->assertCreated()
            ->assertJsonPath('data.tong_so_luong', 2)
            ->assertJsonPath('data.tong_tien_hang', 200_000);

        $this->assertDatabaseHas('san_pham', [
            'id' => $sp->id,
            'so_luong_ton' => 10,
        ]);

        // Admin bị chặn dùng giỏ hàng (403)
        $this->actingAs($this->admin)
            ->getJson('/api/v1/gio-hang')
            ->assertForbidden();

        // Customer thêm vào giỏ DB
        $res = $this->actingAs($this->customer)
            ->postJson('/api/v1/gio-hang', [
                'san_pham_id' => $sp->id,
                'so_luong' => 3,
            ])
            ->assertCreated();

        $lineId = (int) $res->json('data.items.0.id');

        // Customer khác không thể sửa/xóa dòng giỏ của customer A
        $this->actingAs($this->otherCustomer)
            ->patchJson("/api/v1/gio-hang/{$lineId}", ['so_luong' => 1])
            ->assertNotFound();

        $this->actingAs($this->otherCustomer)
            ->deleteJson("/api/v1/gio-hang/{$lineId}")
            ->assertNotFound();

        // Customer A cập nhật số lượng hợp lệ & vượt tồn kho
        $this->actingAs($this->customer)
            ->patchJson("/api/v1/gio-hang/{$lineId}", ['so_luong' => 11])
            ->assertStatus(409);

        $this->actingAs($this->customer)
            ->patchJson("/api/v1/gio-hang/{$lineId}", ['so_luong' => 4])
            ->assertOk()
            ->assertJsonPath('data.tong_tien_hang', 400_000);

        $this->actingAs($this->customer)
            ->deleteJson("/api/v1/gio-hang/{$lineId}")
            ->assertNoContent();
    }

    public function test_guest_cart_merges_into_customer_cart_capped_by_stock(): void
    {
        $sp1 = $this->createProduct('SP002', 'Lập trình Web Laravel', 120_000, 5);
        $sp2 = $this->createProduct('SP003', 'Cơ sở dữ liệu', 80_000, 3);

        // Customer đã có sẵn 3 quyển sp1
        $this->actingAs($this->customer)
            ->postJson('/api/v1/gio-hang', [
                'san_pham_id' => $sp1->id,
                'so_luong' => 3,
            ])
            ->assertCreated();

        // Giả lập session guest có 4 quyển sp1 (tổng 7 > tồn 5 -> cap về 5) và 2 quyển sp2
        $session = $this->app['session']->driver();
        $session->start();
        $session->put('guest_cart_items', [
            $sp1->id => 4,
            $sp2->id => 2,
        ]);

        /** @var GioHangServiceInterface $cartService */
        $cartService = app(GioHangServiceInterface::class);
        $mergeResult = $cartService->hopNhatGioKhach($this->customer, $session);

        $this->assertNotNull($mergeResult->cartId);
        $this->assertCount(2, $mergeResult->changedLines);
        $this->assertNotEmpty($mergeResult->warnings);

        $cart = GioHang::query()->where('user_id', $this->customer->id)->firstOrFail();
        $this->assertDatabaseHas('chi_tiet_gio_hang', [
            'gio_hang_id' => $cart->id,
            'san_pham_id' => $sp1->id,
            'so_luong' => 5,
        ]);
        $this->assertDatabaseHas('chi_tiet_gio_hang', [
            'gio_hang_id' => $cart->id,
            'san_pham_id' => $sp2->id,
            'so_luong' => 2,
        ]);

        // Gọi lại lần 2 không nhân đôi số lượng
        $secondMerge = $cartService->hopNhatGioKhach($this->customer, $session);
        $this->assertSame([], $secondMerge->changedLines);
    }

    public function test_two_different_coupons_apply_correctly_and_same_type_is_blocked(): void
    {
        $sp = $this->createProduct('SP004', 'Toán rời rạc', 200_000, 10);

        $pct1 = $this->createCoupon('PCT10', LoaiGiamGia::PHAN_TRAM, 10, 100_000, 30_000);
        $pct2 = $this->createCoupon('PCT20', LoaiGiamGia::PHAN_TRAM, 20, 100_000, 50_000);
        $fix1 = $this->createCoupon('FIX15K', LoaiGiamGia::CO_DINH, 15_000, 100_000, null);

        $this->actingAs($this->customer)
            ->postJson('/api/v1/gio-hang', [
                'san_pham_id' => $sp->id,
                'so_luong' => 1,
            ])
            ->assertCreated();

        // Áp mã phần trăm 10% của 200.000 = 20.000đ
        $this->actingAs($this->customer)
            ->postJson('/api/v1/ma-giam-gia/ap-dung', ['ma' => 'pct10'])
            ->assertOk()
            ->assertJsonPath('data.giam_gia_phan_tram', 20_000)
            ->assertJsonPath('data.tong_giam_gia', 20_000);

        // Chặn áp thêm mã phần trăm thứ 2
        $this->actingAs($this->customer)
            ->postJson('/api/v1/ma-giam-gia/ap-dung', ['ma' => $pct2->ma])
            ->assertStatus(422);

        // Cho phép áp thêm mã cố định 15.000đ -> tổng giảm 35.000đ, còn 165.000đ
        $this->actingAs($this->customer)
            ->postJson('/api/v1/ma-giam-gia/ap-dung', ['ma' => $fix1->ma])
            ->assertOk()
            ->assertJsonPath('data.giam_gia_phan_tram', 20_000)
            ->assertJsonPath('data.giam_gia_co_dinh', 15_000)
            ->assertJsonPath('data.tong_giam_gia', 35_000)
            ->assertJsonPath('data.tam_tinh_sau_giam', 165_000);

        // Gỡ mã phần trăm
        $this->actingAs($this->customer)
            ->deleteJson("/api/v1/ma-giam-gia/{$pct1->id}")
            ->assertNoContent();
    }

    public function test_checkout_creates_order_snapshots_deducts_stock_and_is_idempotent(): void
    {
        $sp = $this->createProduct('SP005', 'Mạng máy tính', 150_000, 8);
        $coupon = $this->createCoupon('GIAM20K', LoaiGiamGia::CO_DINH, 20_000, 100_000, null);

        $ktx = new KhuKyTucXa();
        $ktx->forceFill([
            'ma_khu' => 'KTX-A',
            'ten_khu' => 'KTX Khu A - ĐH Sư phạm',
            'dia_chi' => '459 Tôn Đức Thắng, Liên Chiểu',
            'phi_giao_hang' => 10_000,
            'trang_thai' => 1,
        ])->save();

        $this->actingAs($this->customer)
            ->postJson('/api/v1/gio-hang', [
                'san_pham_id' => $sp->id,
                'so_luong' => 2,
            ])
            ->assertCreated();

        $this->actingAs($this->customer)
            ->postJson('/api/v1/ma-giam-gia/ap-dung', ['ma' => $coupon->ma])
            ->assertOk();

        $idempotencyKey = (string) Str::uuid();
        $payload = [
            'idempotency_key' => $idempotencyKey,
            'ten_nguoi_nhan' => 'Nguyễn Võ Khánh Linh',
            'so_dien_thoai_nhan' => '0905123456',
            'hinh_thuc_nhan_hang' => 'giao_ky_tuc_xa',
            'khu_ky_tuc_xa_id' => $ktx->id,
            'phuong_thuc_thanh_toan' => 'cod',
            'ghi_chu_khach_hang' => 'Giao cổng chính KTX',
        ];

        // Đặt hàng lần 1
        $response = $this->actingAs($this->customer)
            ->post('/dat-hang', $payload);

        $order = DonHang::query()->where('user_id', $this->customer->id)->firstOrFail();
        $response->assertRedirect(route('dat-hang.ket-qua', ['ma' => $order->ma_don_hang]));

        // Tiền hàng: 300.000, Giảm: 20.000, Phí KTX: 10.000 -> Tổng: 290.000
        $this->assertSame(300_000, (int) $order->tong_tien_hang);
        $this->assertSame(20_000, (int) $order->tong_giam_gia);
        $this->assertSame(10_000, (int) $order->phi_giao_hang);
        $this->assertSame(290_000, (int) $order->tong_thanh_toan);
        $this->assertSame(TrangThaiDonHang::CHO_XAC_NHAN, $order->trang_thai);

        // Tồn kho giảm từ 8 -> 6 và có log ban_hang
        $this->assertDatabaseHas('san_pham', [
            'id' => $sp->id,
            'so_luong_ton' => 6,
        ]);
        $this->assertDatabaseHas('bien_dong_ton_kho', [
            'san_pham_id' => $sp->id,
            'loai_bien_dong' => LoaiBienDongTonKho::BAN_HANG->value,
            'so_luong_thay_doi' => -2,
            'ton_truoc' => 8,
            'ton_sau' => 6,
        ]);

        // Mã giảm giá được ghi nhận da_su_dung
        $this->assertDatabaseHas('su_dung_ma', [
            'ma_giam_gia_id' => $coupon->id,
            'user_id' => $this->customer->id,
            'don_hang_id' => $order->id,
            'trang_thai' => TrangThaiSuDungMa::DA_SU_DUNG->value,
        ]);

        // Giỏ hàng đã trống
        $cart = GioHang::query()->where('user_id', $this->customer->id)->firstOrFail();
        $this->assertSame(0, ChiTietGioHang::query()->where('gio_hang_id', $cart->id)->count());

        // Gửi lại đúng request trùng idempotency_key -> không tạo đơn thứ 2, không trừ tồn lần 2
        $this->actingAs($this->customer)
            ->post('/dat-hang', $payload)
            ->assertRedirect(route('dat-hang.ket-qua', ['ma' => $order->ma_don_hang]));

        $this->assertSame(1, DonHang::query()->where('user_id', $this->customer->id)->count());
        $this->assertDatabaseHas('san_pham', [
            'id' => $sp->id,
            'so_luong_ton' => 6,
        ]);
    }

    public function test_zero_total_order_sets_no_payment_required_and_customer_can_cancel(): void
    {
        $sp = $this->createProduct('SP006', 'Sổ tay sinh viên', 30_000, 5);
        $coupon = $this->createCoupon('FREE30K', LoaiGiamGia::CO_DINH, 30_000, 0, null);

        $this->actingAs($this->customer)
            ->postJson('/api/v1/gio-hang', [
                'san_pham_id' => $sp->id,
                'so_luong' => 1,
            ])
            ->assertCreated();

        $this->actingAs($this->customer)
            ->postJson('/api/v1/ma-giam-gia/ap-dung', ['ma' => $coupon->ma])
            ->assertOk();

        $this->actingAs($this->customer)
            ->post('/dat-hang', [
                'idempotency_key' => (string) Str::uuid(),
                'ten_nguoi_nhan' => 'Sinh Viên A',
                'so_dien_thoai_nhan' => '0905000111',
                'hinh_thuc_nhan_hang' => 'nhan_tai_cua_hang',
                'phuong_thuc_thanh_toan' => 'momo',
            ])
            ->assertRedirect();

        $order = DonHang::query()->where('user_id', $this->customer->id)->firstOrFail();
        $this->assertSame(0, (int) $order->tong_thanh_toan);
        $this->assertSame(PhuongThucThanhToan::KHONG_CAN_THANH_TOAN, $order->phuong_thuc_thanh_toan);
        $this->assertSame(TrangThaiThanhToan::KHONG_CAN_THANH_TOAN, $order->trang_thai_thanh_toan);
        $this->assertDatabaseHas('san_pham', ['id' => $sp->id, 'so_luong_ton' => 4]);

        // Khách hủy đơn trước khi giao -> hoàn tồn về 5 và giải phóng mã giảm giá
        $this->actingAs($this->customer)
            ->post("/don-hang/{$order->ma_don_hang}/huy", [
                'ly_do_huy' => 'Đặt nhầm sản phẩm, muốn đổi cuốn khác',
            ])
            ->assertRedirect(route('don-hang.show', ['ma' => $order->ma_don_hang]));

        $order->refresh();
        $this->assertSame(TrangThaiDonHang::DA_HUY, $order->trang_thai);
        $this->assertNotNull($order->hoan_ton_at);
        $this->assertDatabaseHas('san_pham', ['id' => $sp->id, 'so_luong_ton' => 5]);
        $this->assertDatabaseHas('su_dung_ma', [
            'ma_giam_gia_id' => $coupon->id,
            'user_id' => $this->customer->id,
            'trang_thai' => TrangThaiSuDungMa::DA_GIAI_PHONG->value,
        ]);
    }

    public function test_expired_momo_order_cancellation_contract_ic10(): void
    {
        $sp = $this->createProduct('SP007', 'Trí tuệ nhân tạo', 110_000, 4);

        $this->actingAs($this->customer)
            ->postJson('/api/v1/gio-hang', [
                'san_pham_id' => $sp->id,
                'so_luong' => 1,
            ])
            ->assertCreated();

        $this->actingAs($this->customer)
            ->post('/dat-hang', [
                'idempotency_key' => (string) Str::uuid(),
                'ten_nguoi_nhan' => 'Sinh Viên A',
                'so_dien_thoai_nhan' => '0905222333',
                'hinh_thuc_nhan_hang' => 'nhan_tai_cua_hang',
                'phuong_thuc_thanh_toan' => 'momo',
            ])
            ->assertRedirect();

        $order = DonHang::query()->where('user_id', $this->customer->id)->firstOrFail();
        $this->assertDatabaseHas('san_pham', ['id' => $sp->id, 'so_luong_ton' => 3]);

        /** @var DonHangServiceInterface $orderService */
        $orderService = app(DonHangServiceInterface::class);
        $expiryResult = $orderService->huyDonHetHan(
            $order,
            new VerifiedGatewayResult(
                1,
                'REQ_EXPIRED_1',
                $order->ma_don_hang,
                TrangThaiGiaoDich::HET_HAN,
                110_000,
                null,
                null,
                new DateTimeImmutable('now'),
                'momo_query'
            )
        );

        $this->assertTrue($expiryResult->cancelled);
        $this->assertFalse($expiryResult->reconciliationRequired);
        $this->assertDatabaseHas('san_pham', ['id' => $sp->id, 'so_luong_ton' => 4]);
    }

    private function createUser(string $name, string $email, string $role): User
    {
        $user = new User();
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('LTW01@Test123'),
            'vai_tro' => $role,
            'trang_thai' => 'hoat_dong',
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function createProduct(string $code, string $name, int $price, int $stock): SanPham
    {
        $sp = new \App\Models\SanPham();
        $sp->forceFill([
            'danh_muc_id' => $this->danhMuc->id,
            'ma_san_pham' => $code,
            'ten' => $name,
            'slug' => Str::slug($name).'-'.Str::lower($code),
            'gia_ban' => $price,
            'so_luong_ton' => $stock,
            'trang_thai' => 'hoat_dong',
        ])->save();

        return $sp;
    }

  private function createCoupon(
        string $code,
        LoaiGiamGia $type,
        int $value,
        int $minOrder,
        ?int $maxDiscount
    ): MaGiamGia {
        $coupon = new MaGiamGia();
        $coupon->forceFill([
            'ma' => $code,
            'ten' => "Ưu đãi {$code}",
            'loai_giam_gia' => $type,
            'gia_tri' => $value,
            'gia_tri_don_toi_thieu' => $minOrder,
            'giam_toi_da' => $maxDiscount,
            'gioi_han_su_dung' => 50,
            'bat_dau_at' => \Illuminate\Support\Carbon::now()->subDay(),
            'ket_thuc_at' => \Illuminate\Support\Carbon::now()->addDays(7),
            'trang_thai' => 'hoat_dong',
        ])->save();

        return $coupon;
    }
}