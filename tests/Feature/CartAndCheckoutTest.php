<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\DonHangServiceInterface;
use App\Contracts\GioHangServiceInterface;
use App\Contracts\HoanTienServiceInterface;
use App\Contracts\TonKhoServiceInterface;
use App\DTOs\VerifiedGatewayResult;
use App\Enums\LoaiBienDongTonKho;
use App\Enums\LoaiGiamGia;
use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDonHang;
use App\Enums\TrangThaiGiaoDich;
use App\Enums\TrangThaiSuDungMa;
use App\Enums\TrangThaiThanhToan;
use App\Exceptions\BusinessException;
use App\Models\CauHinhGiaoHang;
use App\Models\ChiTietDon;
use App\Models\ChiTietGioHang;
use App\Models\DanhMuc;
use App\Models\DonHang;
use App\Models\GiaoDichThanhToan;
use App\Models\GioHang;
use App\Models\KhuKyTucXa;
use App\Models\MaGiamGia;
use App\Models\SanPham;
use App\Models\User;
use App\Services\DonHangService;
use App\Services\RoutingDistance;
use App\Services\TonKhoService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Carbon;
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

        $this->danhMuc = new DanhMuc;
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

        $ktx = new KhuKyTucXa;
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
        $this->post('/dat-hang/xac-nhan', $payload)->assertOk();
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

        $payload = [
            'idempotency_key' => (string) Str::uuid(),
            'ten_nguoi_nhan' => 'Sinh Viên A',
            'so_dien_thoai_nhan' => '0905000111',
            'hinh_thuc_nhan_hang' => 'nhan_tai_cua_hang',
            'phuong_thuc_thanh_toan' => 'momo',
        ];
        $this->post('/dat-hang/xac-nhan', $payload)->assertOk();
        $this->post('/dat-hang', $payload)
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

    public function test_disabled_wallet_blocks_new_payments_but_allows_cod(): void
    {
        config(['momo.enabled' => false]);
        $payload = $this->basket('momo');
        $this->get('/dat-hang')->assertOk()->assertDontSee('value="momo"', false);
        foreach (['/dat-hang/xac-nhan', '/dat-hang'] as $path) {
            $this->postJson($path, $payload)->assertUnprocessable()->assertJsonValidationErrors('phuong_thuc_thanh_toan');
        }
        $this->postJson(route('momo.create'), ['ma_don_hang' => 'TEST'])->assertForbidden();
        $payload['phuong_thuc_thanh_toan'] = 'cod';
        $this->post('/dat-hang/xac-nhan', $payload)->assertOk();
        $this->post('/dat-hang', $payload)->assertRedirect();
        $this->assertDatabaseHas('don_hang', ['phuong_thuc_thanh_toan' => 'cod', 'user_id' => $this->customer->id]);
    }

    private function enableQr(): void
    {
        config(['momo.enabled' => false, 'sepay.enabled' => true, 'sepay.webhook_enabled' => true, 'sepay.account' => '00123456', 'sepay.secret' => 'test-only']);
    }

    private function notifyQr(DonHang $order, array $changes = [], int $offset = 0, string $suffix = '')
    {
        $raw = json_encode($changes + [
            'id' => 101, 'gateway' => 'MBBank', 'accountNumber' => '00123456',
            'transferType' => 'in', 'transferAmount' => 110001, 'content' => $order->ma_don_hang,
        ], JSON_PRETTY_PRINT);
        $time = time() + $offset;

        return $this->call('POST', '/api/webhooks/sepay', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_SEPAY_TIMESTAMP' => (string) $time,
            'HTTP_X_SEPAY_SIGNATURE' => 'sha256='.hash_hmac('sha256', "$time.$raw", 'test-only'),
        ], $raw.$suffix);
    }

    public function test_vietqr_checkout_receipt_and_retries(): void
    {
        $this->enableQr();
        $payload = $this->basket('vietqr');
        $this->get('/dat-hang')->assertOk()->assertSee('value="vietqr"', false)->assertDontSee('value="momo"', false);
        $this->post('/dat-hang/xac-nhan', $payload)->assertOk();
        $this->post('/dat-hang', $payload)->assertRedirect();
        $order = DonHang::sole();
        $this->assertSame('vietqr', $order->phuong_thuc_thanh_toan->value);
        $path = '/dat-hang/ket-qua/'.$order->ma_don_hang;
        $this->get($path)->assertOk()->assertSee('amount=110001')->assertSee('des='.$order->ma_don_hang)->assertSee('acc=00123456');
        $status = '/don-hang/'.$order->ma_don_hang.'/thanh-toan';
        $this->getJson($status)->assertOk()->assertJson(['pending' => true]);
        session()->flush();
        $this->actingAs($this->otherCustomer)->getJson($status)->assertNotFound();
        $this->getJson($path)->assertNotFound();
        session()->flush();
        $this->actingAs($this->customer)->get('/admin')->assertForbidden();
        $this->notifyQr($order, ['content' => 'MB '.$order->ma_don_hang.' TEST', 'code' => $order->ma_don_hang])
            ->assertOk()->assertJson(['success' => true]);
        $this->notifyQr($order)->assertOk();
        $this->notifyQr($order, ['id' => 102])->assertOk();
        $this->assertDatabaseCount('giao_dich_thanh_toan', 1);
        $this->assertDatabaseCount('sepay_events', 2);
        $this->assertDatabaseHas('sepay_events', ['id' => 102, 'outcome' => 'already_paid']);
        $this->assertSame('da_thanh_toan', $order->refresh()->trang_thai_thanh_toan->value);
        $this->assertSame('cho_xac_nhan', $order->trang_thai->value);
        $this->assertSame(3, SanPham::sole()->so_luong_ton);
        $this->get($path)->assertOk()->assertDontSee('vietqr.app')->assertSee('Đã nhận thanh toán VietQR');
        $this->get('/don-hang/'.$order->ma_don_hang)->assertOk()->assertSee('Đã nhận thanh toán VietQR');
        $this->getJson($status)->assertOk()->assertJson(['pending' => false]);
        session()->flush();
        $this->actingAs($this->admin)->get('/admin')->assertOk();
        $this->get('/admin/don-hang/'.$order->id)->assertOk()->assertSee('VIETQR');
    }

    public function test_vietqr_rejects_invalid_and_records_exceptions(): void
    {
        $this->enableQr();
        $o = $this->placed('vietqr');
        $this->notifyQr($o, [], 0, ' ')->assertUnauthorized();
        $this->notifyQr($o, [], -301)->assertUnauthorized();
        $this->notifyQr($o, [], 301)->assertUnauthorized();
        $this->assertDatabaseCount('sepay_events', 0);
        foreach ([
            ['transferType' => 'out'], ['transferAmount' => 110000], ['accountNumber' => '123456'],
            ['gateway' => 'Other'], ['content' => 'DH000000ABCDEF'], ['content' => $o->ma_don_hang.'X'],
            ['code' => 'DH000000ABCDEF'], ['content' => $o->ma_don_hang.' DH000000ABCDEF'],
        ] as $i => $bad) {
            $this->notifyQr($o, $bad + ['id' => 200 + $i])->assertOk();
        }
        $this->assertDatabaseCount('sepay_events', 8);
        foreach (['not_incoming', 'amount_mismatch', 'wrong_account', 'wrong_bank', 'unknown_order',
            'invalid_reference', 'invalid_reference', 'invalid_reference'] as $i => $reason) {
            $this->assertDatabaseHas('sepay_events', ['id' => 200 + $i, 'outcome' => $reason]);
        }
        $this->assertSame('chua_thanh_toan', $o->refresh()->trang_thai_thanh_toan->value);
        app(DonHangService::class)->khachHuyDon($o, $this->customer, 'Cancel');
        $this->notifyQr($o)->assertOk();
        $this->assertDatabaseHas('sepay_events', ['outcome' => 'cancelled']);
        $this->assertDatabaseCount('giao_dich_thanh_toan', 0);
        config(['sepay.webhook_enabled' => false]);
        $this->notifyQr($o)->assertNotFound();
    }

    public function test_vietqr_checkout_off_still_accepts_signed_pending_payments(): void
    {
        $this->enableQr();
        $o = $this->placed('vietqr');
        $url = '/don-hang/'.$o->ma_don_hang.'/thanh-toan';
        config(['sepay.enabled' => false]);
        $this->get('/don-hang/'.$o->ma_don_hang)->assertOk()->assertSee('data-vietqr')->assertDontSee('vietqr.app');
        $this->getJson($url)->assertJson(['pending' => true, 'paid' => false]);
        $this->notifyQr($o, [], 0, ' ')->assertUnauthorized();
        $this->notifyQr($o)->assertOk();
        $this->notifyQr($o)->assertOk();
        $this->getJson($url)->assertJson(['pending' => false, 'paid' => true]);
        $this->assertDatabaseCount('giao_dich_thanh_toan', 1);
    }

    public function test_vietqr_cannot_settle_a_cod_order(): void
    {
        $this->enableQr();
        $order = $this->placed('cod');
        $this->notifyQr($order)->assertOk();
        $this->assertDatabaseHas('sepay_events', ['outcome' => 'wrong_method']);
        $this->assertSame('chua_thanh_toan', $order->refresh()->trang_thai_thanh_toan->value);
        $this->assertDatabaseCount('giao_dich_thanh_toan', 0);
    }

    public function test_vietqr_paid_cancellation_is_manual_only(): void
    {
        $this->enableQr();
        $o = $this->placed('vietqr');
        $this->notifyQr($o)->assertOk();
        app(DonHangService::class)->khachHuyDon($o, $this->customer, 'Cancel');
        $this->assertDatabaseHas('hoan_tien', ['ma_ket_qua' => 'SEPAY_MANUAL', 'trang_thai' => 'can_doi_soat']);
        $this->assertSame(4, SanPham::sole()->so_luong_ton);
    }

    public function test_vietqr_disabled_or_incomplete_config_fails_closed(): void
    {
        $this->enableQr();
        $payload = $this->basket('vietqr');
        foreach (['sepay.enabled' => false, 'sepay.secret' => '', 'sepay.account' => '', 'sepay.bank' => 'Other'] as $key => $value) {
            $original = config($key);
            config([$key => $value]);
            $this->get('/dat-hang')->assertOk()->assertDontSee('value="vietqr"', false);
            $this->postJson('/dat-hang', $payload)->assertUnprocessable();
            config([$key => $original]);
        }
        $this->assertDatabaseCount('don_hang', 0);
    }

    public function test_unpaid_vietqr_cannot_prepare(): void
    {
        $this->enableQr();
        $o = $this->placed('vietqr');
        $this->expectException(BusinessException::class);
        app(DonHangServiceInterface::class)->chuyenTrangThai($o, TrangThaiDonHang::DANG_CHUAN_BI, $this->admin, null, 'prepare');
    }

    private function basket(string $method = 'cod'): array
    {
        $sp = $this->createProduct('NEW', 'Book', 110001, 4);
        $this->actingAs($this->customer)->postJson('/api/v1/gio-hang', ['san_pham_id' => $sp->id, 'so_luong' => 1])->assertCreated();

        return ['idempotency_key' => (string) Str::uuid(), 'ten_nguoi_nhan' => 'Test Name', 'so_dien_thoai_nhan' => '0905222333', 'hinh_thuc_nhan_hang' => 'nhan_tai_cua_hang', 'phuong_thuc_thanh_toan' => $method];
    }

    private function placed(string $method = 'cod'): DonHang
    {
        $payload = $this->basket($method);
        app(DonHangService::class)->preview($this->customer, session()->driver(), $payload);

        return app(DonHangService::class)->taoDonHang($this->customer, session()->driver(), $payload);
    }

    private function receipt(DonHang $o, bool $paid)
    {
        return GiaoDichThanhToan::forceCreate([
            'don_hang_id' => $o->id, 'ma_giao_dich' => 'TX', 'phuong_thuc' => 'momo', 'ma_yeu_cau' => 'REQ', 'ma_don_cong_thanh_toan' => 'GW',
            'so_tien_yeu_cau' => $o->tong_thanh_toan, 'so_tien_thuc_thu' => $paid ? $o->tong_thanh_toan : 0,
            'trang_thai' => $paid ? 'thanh_cong' : 'that_bai', 'ma_giao_dich_doi_tac' => $paid ? '12345' : null,
            'thanh_cong_luc' => $paid ? now() : null, 'xac_minh_luc' => now(), 'nguon_xac_minh' => 'doi_soat', 'doi_soat_lan_cuoi_luc' => now(), 'so_lan_doi_soat' => 1,
        ])->fresh();
    }

    public function test_expired_momo_order_cancellation_contract_ic10(): void
    {
        $this->freezeSecond();
        $o = $this->placed('momo');
        $s = app(DonHangServiceInterface::class);
        $proof = fn ($req) => new VerifiedGatewayResult(1, $req, 'GW', TrangThaiGiaoDich::THAT_BAI, 110001, 0, null, now()->toImmutable(), 'doi_soat');
        $this->assertFalse($s->huyDonHetHan($o, $proof('REQ'))->cancelled);
        $this->travel(16)->minutes();
        $this->assertFalse($s->huyDonHetHan($o, $proof('REQ'))->cancelled);
        $this->receipt($o, false);
        $this->assertFalse($s->huyDonHetHan($o, $proof('wrong'))->cancelled);
        $this->assertSame(3, SanPham::first()->so_luong_ton);
        $result = $s->huyDonHetHan($o, $proof('REQ'));
        $this->assertTrue($result->cancelled);
        $this->assertFalse($result->reconciliationRequired);
        $this->assertFalse($s->huyDonHetHan($o, $proof('REQ'))->cancelled);
        $this->assertSame(4, SanPham::first()->so_luong_ton);
    }

    public function test_paid_cancel_registers_once(): void
    {
        $o = $this->placed('momo');
        $tx = $this->receipt($o, true);
        $o->forceFill(['giao_dich_duoc_chap_nhan_id' => $tx->id, 'trang_thai_thanh_toan' => 'da_thanh_toan', 'da_thanh_toan_at' => now()])->save();
        $this->post('/don-hang/'.$o->ma_don_hang.'/huy', ['ly_do_huy' => 'Cancel'])->assertSessionHas('success');
        $this->assertDatabaseHas('hoan_tien', ['nguoi_yeu_cau_id' => null, 'so_tien_yeu_cau' => 110001]);
        $this->assertSame(TrangThaiThanhToan::CHO_HOAN_TIEN, $o->fresh()->trang_thai_thanh_toan);
        $this->post('/don-hang/'.$o->ma_don_hang.'/huy', ['ly_do_huy' => 'Cancel']);
        $this->assertDatabaseCount('hoan_tien', 1);
        $this->assertSame(4, SanPham::first()->so_luong_ton);
    }

    public function test_pending_momo_cannot_prepare(): void
    {
        $o = $this->placed('momo');
        $this->expectException(BusinessException::class);
        app(DonHangServiceInterface::class)->chuyenTrangThai($o, TrangThaiDonHang::DANG_CHUAN_BI, $this->admin, null, 'prepare');
    }

    public function test_cod_requires_confirmation_and_real_review(): void
    {
        $o = $this->placed();
        $s = app(DonHangServiceInterface::class);
        $sp = SanPham::first();
        $s->chuyenTrangThai($o, TrangThaiDonHang::DANG_CHUAN_BI, $this->admin, null, 'prepare');
        $this->post('/don-hang/'.$o->ma_don_hang.'/huy', ['ly_do_huy' => 'Cancel'])->assertSessionHas('error');
        $s->chuyenTrangThai($o, TrangThaiDonHang::SAN_SANG, $this->admin, null, 'ready');
        $this->assertNull($s->timChiTietDonDaHoanTat($this->customer, $sp));
        $url = '/admin/don-hang/'.$o->id.'/trang-thai';
        $data = ['trang_thai_moi' => 'hoan_tat', 'operation_id' => (string) Str::uuid()];
        $this->flushSession()->actingAs($this->admin)->patch($url, $data)->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('error');
        $this->patch($url, $data + ['confirm_cod' => 1])->assertSessionHas('success');
        $this->assertDatabaseHas('giao_dich_thanh_toan', ['nguoi_xac_nhan_id' => $this->admin->id, 'so_tien_thuc_thu' => 110001]);
        $this->assertNull($s->timChiTietDonDaHoanTat($this->otherCustomer, $sp));
        $uri = '/api/v1/san-pham/'.$sp->id.'/danh-gia';
        $this->flushSession()->actingAs($this->customer)->postJson($uri, ['so_sao' => 5])->assertCreated();
        $this->postJson($uri, ['so_sao' => 5])->assertConflict();
    }

    public function test_category_visibility_and_unavailable_line(): void
    {
        $p = $this->basket();
        $this->danhMuc->forceFill(['trang_thai' => 'vo_hieu_hoa'])->save();
        $this->getJson('/api/v1/gio-hang')->assertJsonPath('data.items.0.hop_le', false);
        $this->post('/dat-hang', $p)->assertSessionHas('error');
        $this->assertDatabaseCount('don_hang', 0);
    }

    public function test_quote_confirmation_and_cart_change(): void
    {
        $p = $this->basket();
        $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $this->patchJson('/api/v1/gio-hang/'.ChiTietGioHang::first()->id, ['so_luong' => 2])->assertOk();
        $this->post('/dat-hang', $p)->assertSessionHas('error');
        $this->assertDatabaseCount('don_hang', 0);
    }

    public function test_admin_stock_guard(): void
    {
        $this->basket();
        $this->expectException(BusinessException::class);
        app(TonKhoService::class)->dieuChinh(SanPham::first(), 1, 'test', $this->customer, 'stock');
    }

    public function test_cart_forms_and_momo_recovery(): void
    {
        $p = $this->basket('momo');
        $this->get('/gio-hang')->assertOk()->assertSee('data-cart', false)->assertDontSee('<script>', false);
        $this->get('/dat-hang')->assertOk()->assertSee('dat-hang/xac-nhan', false)->assertDontSee('<script>', false);
        $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $this->post('/dat-hang', $p)->assertSessionHas('error');
        $o = DonHang::sole();
        $this->get('/don-hang/'.$o->ma_don_hang)->assertOk()->assertSee('thanh-toan/momo/khoi-tao', false);
        $this->get('/don-hang')->assertOk()->assertSee($o->ma_don_hang);
        $this->get('/dat-hang/ket-qua/'.$o->ma_don_hang)->assertOk();
        $this->post('/dat-hang', $p)->assertRedirect();
        $this->assertDatabaseCount('don_hang', 1);
    }

    public function test_checkout_expiry_and_floor(): void
    {
        $this->freezeSecond();
        $p = $this->basket();
        $this->createCoupon('SALE', LoaiGiamGia::PHAN_TRAM, 15, 0, null);
        $this->postJson('/api/v1/ma-giam-gia/ap-dung', ['ma' => 'SALE'])->assertJsonPath('data.tong_giam_gia', 16500);
        $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $this->travel(15)->minutes();
        $this->post('/dat-hang', $p)->assertSessionHas('error');
        $this->assertDatabaseCount('su_dung_ma', 0);
        $this->assertDatabaseCount('chi_tiet_gio_hang', 1);
    }

    public function test_return_replay_and_reason(): void
    {
        $o = $this->placed();
        $o->forceFill(['trang_thai' => 'dang_giao', 'bat_dau_giao_at' => now(), 'hinh_thuc_nhan_hang' => 'giao_ky_tuc_xa'])->save();
        $s = app(DonHangServiceInterface::class);
        try {
            $s->chuyenTrangThai($o, TrangThaiDonHang::DA_HUY, $this->admin, null, 'missing');
            $this->fail();
        } catch (BusinessException) {
            $this->assertSame(TrangThaiDonHang::DANG_GIAO, $o->fresh()->trang_thai);
        }
        $s->chuyenTrangThai($o, TrangThaiDonHang::DA_HUY, $this->admin, 'return', 'cancel');
        $this->assertSame(3, SanPham::first()->so_luong_ton);
        $this->flushSession()->actingAs($this->admin);
        foreach ([1, 2] as $n) {
            $this->post('/admin/don-hang/'.$o->id.'/tra-hang')->assertSessionHas('success');
        }
        $this->assertSame(4, SanPham::first()->so_luong_ton);
        $this->assertDatabaseCount('bien_dong_ton_kho', 2);
    }

    public function test_refund_failure_rolls_back_cancellation(): void
    {
        $o = $this->placed('momo');
        $tx = $this->receipt($o, true);
        $o->forceFill(['giao_dich_duoc_chap_nhan_id' => $tx->id, 'trang_thai_thanh_toan' => 'da_thanh_toan'])->save();
        $this->mock(HoanTienServiceInterface::class)->shouldReceive('taoYeuCau')->once()->andThrow(new \RuntimeException('registration failed'));
        try {
            app(DonHangService::class)->khachHuyDon($o, $this->customer, 'cancel');
            $this->fail();
        } catch (\RuntimeException $e) {
            $this->assertSame('registration failed', $e->getMessage());
        }
        $this->assertSame(TrangThaiDonHang::CHO_XAC_NHAN, $o->fresh()->trang_thai);
        $this->assertSame(3, SanPham::first()->so_luong_ton);
        $this->assertDatabaseCount('lich_su_trang_thai_don', 1);
    }

    public function test_cart_html_fallback_and_stock_replay(): void
    {
        $sp = $this->createProduct('FALLBACK', 'Book', 5000, 5);
        $this->post('/gio-hang/them', ['san_pham_id' => $sp->id, 'so_luong' => 1])->assertRedirect('/gio-hang');
        $this->patch('/gio-hang/'.$sp->id, ['so_luong' => 2])->assertRedirect('/gio-hang');
        $this->getJson('/api/v1/gio-hang')->assertJsonPath('data.tong_tien_hang', 10000);
        $this->delete('/gio-hang/'.$sp->id)->assertRedirect('/gio-hang');
        $s = app(TonKhoServiceInterface::class);
        foreach ([1, 2] as $n) {
            $s->dieuChinh($sp, 1, 'stock', $this->admin, 'key');
        }
        $this->assertSame(6, $sp->fresh()->so_luong_ton);
        $this->expectException(BusinessException::class);
        $s->dieuChinh($sp, 2, 'stock', $this->admin, 'key');
    }

    public function test_bindings_and_checkout_visibility(): void
    {
        foreach (['SanPham', 'ThanhToan', 'HoanTien', 'GiaoHang', 'GioHang', 'DonHang', 'TonKho'] as $name) {
            $interface = 'App\\Contracts\\'.$name.'ServiceInterface';
            $this->assertTrue(app()->bound($interface));
            $this->assertInstanceOf($interface, app($interface));
        }
        $p = $this->basket();
        $this->get('/san-pham/'.SanPham::first()->slug)->assertOk()->assertSee('/gio-hang/them', false);
        $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $this->danhMuc->forceFill(['trang_thai' => 'vo_hieu_hoa'])->save();
        $this->post('/dat-hang', $p)->assertSessionHas('error');
        $this->assertDatabaseCount('don_hang', 0);
    }

    public function test_merge_rollback_and_retry(): void
    {
        $sp = $this->createProduct('RETRY', 'Book', 5000, 5);
        $session = session()->driver();
        $session->put('guest_cart_items', [$sp->id => 2]);
        $fail = true;
        ChiTietGioHang::creating(function () use (&$fail) {
            if ($fail) {
                throw new \RuntimeException('rollback');
            }
        });
        $s = app(GioHangServiceInterface::class);
        try {
            $s->hopNhatGioKhach($this->customer, $session);
            $this->fail();
        } catch (\RuntimeException $e) {
            $this->assertSame('rollback', $e->getMessage());
        }
        $this->assertDatabaseCount('gio_hang', 0);
        $this->assertTrue($session->has('guest_cart_items'));
        $fail = false;
        $token = $session->get('guest_cart_merge_token');
        $s->hopNhatGioKhach($this->customer, $session);
        $this->assertFalse($session->has('guest_cart_items'));
        $session->put(['guest_cart_items' => [$sp->id => 2], 'guest_cart_merge_token' => $token]);
        $s->hopNhatGioKhach($this->customer, $session);
        $this->assertSame(2, ChiTietGioHang::sole()->so_luong);
    }

    public function test_changed_dorm_and_payload_require_fresh_confirmation(): void
    {
        $area = KhuKyTucXa::forceCreate(['ma_khu' => 'NEW', 'ten_khu' => 'KTX', 'dia_chi' => 'Test', 'phi_giao_hang' => 5000, 'trang_thai' => 1]);
        $p = $this->basket();
        $p['hinh_thuc_nhan_hang'] = 'giao_ky_tuc_xa';
        $p['khu_ky_tuc_xa_id'] = $area->id;
        $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $this->post('/dat-hang', array_replace($p, ['ten_nguoi_nhan' => 'Changed']))->assertSessionHas('error');
        $area->forceFill(['phi_giao_hang' => 6000])->save();
        $this->post('/dat-hang', $p)->assertSessionHas('error');
        $this->assertDatabaseCount('don_hang', 0);
    }

    public function test_no_review_for_cancelled_and_wrong_product(): void
    {
        $o = $this->placed();
        $s = app(DonHangServiceInterface::class);
        $other = $this->createProduct('DIFF', 'Other', 10000, 1);
        $this->assertNull($s->timChiTietDonDaHoanTat($this->customer, $other));
        $this->post('/don-hang/'.$o->ma_don_hang.'/huy', ['ly_do_huy' => 'cancel'])->assertSessionHas('success');
        $this->assertNull($s->timChiTietDonDaHoanTat($this->customer, SanPham::first()));
        $this->flushSession()->actingAs($this->otherCustomer)->get('/don-hang/'.$o->ma_don_hang)->assertNotFound();
    }

    public function test_pickup_cannot_ship_or_reuse_event(): void
    {
        $o = $this->placed();
        $s = app(DonHangServiceInterface::class);
        foreach ([1, 2] as $n) {
            $s->chuyenTrangThai($o, TrangThaiDonHang::DANG_CHUAN_BI, $this->admin, null, 'prepare');
        }
        foreach (['prepare', 'ship'] as $key) {
            try {
                $s->chuyenTrangThai($o, TrangThaiDonHang::DANG_GIAO, $this->admin, null, $key);
                $this->fail();
            } catch (BusinessException) {
                $this->assertSame(TrangThaiDonHang::DANG_CHUAN_BI, $o->fresh()->trang_thai);
            }
        }
        $this->assertDatabaseCount('lich_su_trang_thai_don', 2);
    }

    public function test_durable_merge_replays_without_cache_and_rejects_conflict(): void
    {
        $sp = $this->createProduct('MERGE', 'Book', 5000, 9);
        $session = session()->driver();
        $snapshot = ['guest_cart_items' => [$sp->id => 2], 'guest_cart_merge_token' => (string) Str::uuid()];
        $session->put($snapshot);
        $service = app(GioHangServiceInterface::class);
        $first = $service->hopNhatGioKhach($this->customer, $session);
        $this->assertFalse($first->replayed);

        cache()->flush();
        app()->forgetInstance(GioHangServiceInterface::class);
        $session->put($snapshot);
        $again = app(GioHangServiceInterface::class)->hopNhatGioKhach($this->customer, $session);
        $this->assertTrue($again->replayed);
        $this->assertSame($first->changedLines, $again->changedLines);
        $this->assertSame(2, ChiTietGioHang::sole()->so_luong);
        $session->put($snapshot);
        $this->assertFalse($service->hopNhatGioKhach($this->otherCustomer, $session)->replayed);
        $this->assertDatabaseCount('lich_su_hop_nhat_gio_hang', 2);
        $session->put($snapshot);
        $session->put('guest_cart_items', [$sp->id => 3]);
        try {
            $service->hopNhatGioKhach($this->customer, $session);
            $this->fail();
        } catch (BusinessException $e) {
            $this->assertSame(409, $e->httpStatus);
        }
        $this->assertSame([$sp->id => 3], $session->get('guest_cart_items'));
        $this->assertSame(4, (int) ChiTietGioHang::sum('so_luong'));
    }

    public function test_merge_marker_rollback_and_changed_session(): void
    {
        $sp = $this->createProduct('NEST', 'Book', 5000, 9);
        $session = session()->driver();
        $session->put(['guest_cart_items' => [$sp->id => 1], 'guest_cart_merge_token' => (string) Str::uuid()]);
        $service = app(GioHangServiceInterface::class);
        $db = app('db')->connection();
        $db->beginTransaction();
        $service->hopNhatGioKhach($this->customer, $session);
        $db->rollBack();
        $this->assertTrue($session->has('guest_cart_items'));
        $this->assertDatabaseCount('lich_su_hop_nhat_gio_hang', 0);
        $this->assertDatabaseCount('gio_hang', 0);
        $db->transaction(function () use ($session, $sp, $service) {
            $service->hopNhatGioKhach($this->customer, $session);
            $session->put(['guest_cart_items' => [$sp->id => 3], 'guest_cart_merge_token' => (string) Str::uuid()]);
        });
        $this->assertSame([$sp->id => 3], $session->get('guest_cart_items'));
        $this->assertSame(1, ChiTietGioHang::sole()->so_luong);
    }

    public function test_coupons_stay_until_physical_return(): void
    {
        $p = $this->basket();
        $this->createCoupon('RET', LoaiGiamGia::CO_DINH, 1000, 0, null);
        $this->postJson('/api/v1/ma-giam-gia/ap-dung', ['ma' => 'RET'])->assertOk();
        $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $this->post('/dat-hang', $p)->assertSessionHas('success');
        $o = DonHang::sole();
        $o->forceFill(['trang_thai' => 'dang_giao', 'bat_dau_giao_at' => now(), 'hinh_thuc_nhan_hang' => 'giao_ky_tuc_xa'])->save();
        $s = app(DonHangServiceInterface::class);
        $s->chuyenTrangThai($o, TrangThaiDonHang::DA_HUY, $this->admin, 'return', 'cancel');
        $this->assertDatabaseHas('su_dung_ma', ['trang_thai' => 'da_su_dung']);
        $s->xacNhanTraHang($o, $this->admin);
        $this->assertDatabaseHas('su_dung_ma', ['trang_thai' => 'da_giai_phong']);
        $stamp = $o->suDungMas()->sole()->giai_phong_at;
        $this->travel(1)->minute();
        $s->xacNhanTraHang($o, $this->admin);
        $this->assertTrue($o->suDungMas()->sole()->giai_phong_at->equalTo($stamp));
    }

    public function test_persisted_checkout_replay_after_session_loss_and_new_cart(): void
    {
        $p = $this->basket();
        $view = $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $p['confirmation'] = $view->viewData('confirmation');
        $this->post('/dat-hang', $p)->assertSessionHas('success');
        $order = DonHang::sole();
        $this->flushSession()->actingAs($this->customer);
        $this->travel(20)->minutes();
        $this->postJson('/api/v1/gio-hang', ['san_pham_id' => SanPham::sole()->id, 'so_luong' => 1])->assertCreated();
        $this->post('/dat-hang', $p)->assertRedirect(route('dat-hang.ket-qua', ['ma' => $order->ma_don_hang]));
        $this->post('/dat-hang', array_replace($p, ['ten_nguoi_nhan' => 'Changed']))->assertSessionHas('error');
        $this->assertDatabaseCount('don_hang', 1);
        $this->assertDatabaseCount('chi_tiet_gio_hang', 1);
        $this->assertSame(3, SanPham::sole()->so_luong_ton);
    }

    public function test_br66_cleanup_waits_for_commit_and_preserves_changes(): void
    {
        $p = $this->basket();
        $session = session()->driver();
        $s = app(DonHangService::class);
        $s->preview($this->customer, $session, $p);
        $db = app('db')->connection();
        $db->beginTransaction();
        $s->taoDonHang($this->customer, $session, $p);
        $count = ChiTietGioHang::count();
        $db->rollBack();
        $this->assertSame(1, $count);
        $this->assertDatabaseCount('don_hang', 0);
        $this->assertDatabaseCount('chi_tiet_gio_hang', 1);
        $db->transaction(function () use ($s, $session, $p) {
            $s->taoDonHang($this->customer, $session, $p);
            ChiTietGioHang::query()->update(['so_luong' => 2]);
        });
        $this->assertSame(2, ChiTietGioHang::sole()->so_luong);
        $s->taoDonHang($this->customer, $session, $p);
        $this->assertSame(2, ChiTietGioHang::sole()->so_luong);
    }

    public function test_delivery_config_and_direction_with_fake_routing(): void
    {
        $p = $this->basket();
        $config = CauHinhGiaoHang::create(['ten_cua_hang' => 'Shop', 'dia_chi_cua_hang' => 'Address', 'vi_do_cua_hang' => 16, 'kinh_do_cua_hang' => 108, 'bat_giao_hang_ngoai' => true]);
        $address = $this->customer->diaChis()->create(['ten_nguoi_nhan' => 'Test', 'so_dien_thoai' => '0905123456', 'dia_chi_chi_tiet' => 'House', 'phuong_xa' => 'Ward', 'tinh_thanh' => 'City', 'vi_do' => 16.01, 'kinh_do' => 108.01]);
        $p['hinh_thuc_nhan_hang'] = 'giao_ngoai_ky_tuc_xa';
        $p['dia_chi_id'] = $address->id;
        $this->mock(RoutingDistance::class)->shouldReceive('metres')->twice()->andReturn(10000);
        $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $config->update(['phi_co_ban' => 6000]);
        $this->post('/dat-hang', $p)->assertSessionHas('error');
        $this->assertDatabaseCount('don_hang', 0);
        $p['idempotency_key'] = (string) Str::uuid();
        $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $this->post('/dat-hang', $p)->assertSessionHas('success');
        $o = DonHang::sole();
        $this->assertSame(36000, $o->phi_giao_hang);
        $s = app(DonHangServiceInterface::class);
        $s->chuyenTrangThai($o, TrangThaiDonHang::DANG_CHUAN_BI, $this->admin, null, 'prep');
        try {
            $s->chuyenTrangThai($o, TrangThaiDonHang::SAN_SANG, $this->admin, null, 'pickup');
            $this->fail();
        } catch (BusinessException) {
            $this->assertNull($o->fresh()->bat_dau_giao_at);
        }
        $this->assertNotNull($s->chuyenTrangThai($o, TrangThaiDonHang::DANG_GIAO, $this->admin, null, 'ship')->bat_dau_giao_at);
    }

    public function test_coupon_changed_and_released_before_dispatch(): void
    {
        $p = $this->basket();
        $coupon = $this->createCoupon('LIMIT', LoaiGiamGia::CO_DINH, 1000, 0, null);
        $coupon->update(['gioi_han_su_dung' => 1]);
        $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $this->post('/gio-hang/ma', ['ma' => 'LIMIT'])->assertRedirect('/gio-hang');
        $this->post('/dat-hang', $p)->assertSessionHas('error');
        $this->assertDatabaseCount('don_hang', 0);
        $p['idempotency_key'] = (string) Str::uuid();
        $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $this->post('/dat-hang', $p)->assertSessionHas('success');
        $o = DonHang::sole();
        $this->post('/don-hang/'.$o->ma_don_hang.'/huy', ['ly_do_huy' => 'Cancel'])->assertSessionHas('success');
        $this->assertDatabaseHas('su_dung_ma', ['trang_thai' => 'da_giai_phong']);
        $this->post('/gio-hang/them', ['san_pham_id' => SanPham::sole()->id, 'so_luong' => 1])->assertRedirect('/gio-hang');
        $this->postJson('/api/v1/ma-giam-gia/ap-dung', ['ma' => 'LIMIT'])->assertOk()->assertJsonPath('data.tong_giam_gia', 1000);
        $this->delete('/gio-hang/ma/'.$coupon->id)->assertRedirect('/gio-hang');
        $this->assertDatabaseCount('su_dung_ma', 1);
    }

    public function test_momo_cancel_releases_held_coupon(): void
    {
        $p = $this->basket('momo');
        $this->createCoupon('HOLD', LoaiGiamGia::CO_DINH, 1000, 0, null);
        $this->postJson('/api/v1/ma-giam-gia/ap-dung', ['ma' => 'HOLD'])->assertOk();
        $s = app(DonHangService::class);
        $s->preview($this->customer, session()->driver(), $p);
        $order = $s->taoDonHang($this->customer, session()->driver(), $p);
        $this->assertDatabaseHas('su_dung_ma', ['trang_thai' => 'giu_cho']);
        $s->khachHuyDon($order, $this->customer, 'cancel');
        $this->assertDatabaseHas('su_dung_ma', ['trang_thai' => 'da_giai_phong']);
    }

    public function test_missing_product_rolls_back_return(): void
    {
        $o = $this->placed();
        $o->forceFill(['trang_thai' => 'dang_giao', 'bat_dau_giao_at' => now(), 'hinh_thuc_nhan_hang' => 'giao_ky_tuc_xa'])->save();
        $s = app(DonHangServiceInterface::class);
        $s->chuyenTrangThai($o, TrangThaiDonHang::DA_HUY, $this->admin, 'return', 'cancel');
        // Simulate an unavailable product in the read model without disabling foreign keys.
        ChiTietDon::retrieved(function ($line) {
            $line->san_pham_id = 999999;
        });
        try {
            $s->xacNhanTraHang($o, $this->admin);
            $this->fail();
        } catch (BusinessException $e) {
            $this->assertSame('MISSING_PRODUCT', $e->errorCode);
        }
        $this->assertNull($o->fresh()->xac_nhan_tra_hang_at);
        $this->assertNull($o->fresh()->hoan_ton_at);
        $this->assertSame(3, SanPham::sole()->so_luong_ton);
    }

    public function test_cart_public_flow_and_guest_warning(): void
    {
        $sp = $this->createProduct('PUBLIC', 'Public Book', 5000, 2);
        $this->get('/san-pham')->assertOk()->assertSee($sp->slug);
        $this->get('/san-pham/'.$sp->slug)->assertOk()->assertSee('/gio-hang/them', false);
        $this->post('/gio-hang/them', ['san_pham_id' => $sp->id, 'so_luong' => 2])->assertRedirect('/gio-hang');
        $sp->forceFill(['so_luong_ton' => 1])->save();
        $this->post('/dang-nhap', ['email' => $this->customer->email, 'password' => 'LTW01@Test123'])->assertSessionHas('cart_warnings');
        $this->get('/')->assertOk()->assertSee($sp->ten);
        $this->get('/dat-hang')->assertOk();
        $this->customer->forceFill(['trang_thai' => 'vo_hieu_hoa'])->save();
        $this->actingAs($this->customer)->getJson('/api/v1/gio-hang')->assertForbidden();
        $this->flushSession()->actingAs($this->otherCustomer);
        $sp->forceFill(['trang_thai' => 'ngung_ban'])->save();
        $this->postJson('/api/v1/gio-hang', ['san_pham_id' => $sp->id, 'so_luong' => 1])->assertStatus(404);
    }

    public function test_two_confirmations_cannot_buy_the_same_cart_before_cleanup(): void
    {
        $p = $this->basket();
        $second = array_replace($p, ['idempotency_key' => (string) Str::uuid()]);
        $s = app(DonHangService::class);
        $session = session()->driver();
        $s->preview($this->customer, $session, $p);
        $s->preview($this->customer, $session, $second);
        app('db')->transaction(function () use ($p, $second, $session, $s) {
            $s->taoDonHang($this->customer, $session, $p);
            try {
                $s->taoDonHang($this->customer, $session, $second);
                $this->fail();
            } catch (BusinessException $e) {
                $this->assertSame(409, $e->httpStatus);
            }
        });
        $this->assertDatabaseCount('don_hang', 1);
        $this->assertSame(3, SanPham::sole()->so_luong_ton);
    }

    public function test_disabled_and_admin_cannot_merge_and_hidden_ktx_is_rejected(): void
    {
        $session = session()->driver();
        $session->put('guest_cart_items', [1 => 2]);
        $this->otherCustomer->forceFill(['trang_thai' => 'vo_hieu_hoa'])->save();
        foreach ([$this->admin, $this->otherCustomer] as $actor) {
            app(GioHangServiceInterface::class)->hopNhatGioKhach($actor, $session);
            $this->assertSame([1 => 2], $session->get('guest_cart_items'));
        }
        $this->assertDatabaseCount('lich_su_hop_nhat_gio_hang', 0);
        $p = $this->basket();
        $area = KhuKyTucXa::forceCreate(['ma_khu' => 'OLD', 'ten_khu' => 'KTX', 'dia_chi' => 'Test', 'phi_giao_hang' => 5000, 'trang_thai' => 0]);
        $p['hinh_thuc_nhan_hang'] = 'giao_ky_tuc_xa';
        $p['khu_ky_tuc_xa_id'] = $area->id;
        $this->post('/dat-hang/xac-nhan', $p)->assertSessionHas('error');
        $this->assertDatabaseCount('don_hang', 0);
    }

    public function test_retry_failed_cleanup_uses_original_line_versions(): void
    {
        $p = $this->basket();
        $view = $this->post('/dat-hang/xac-nhan', $p)->assertOk();
        $p['confirmation'] = $view->viewData('confirmation');
        $db = app('db')->connection();
        $fail = true;
        $db->beforeExecuting(function ($sql) use (&$fail) {
            if ($fail && str_starts_with($sql, 'delete from "chi_tiet_gio_hang"')) {
                throw new QueryException('sqlite', $sql, [], new \RuntimeException('fixture'));
            }
        });
        $this->post('/dat-hang', $p)->assertSessionHas('warning');
        $this->assertDatabaseCount('don_hang', 1);
        $this->assertDatabaseCount('chi_tiet_gio_hang', 1);

        $fail = false;
        $this->flushSession()->actingAs($this->customer);
        $this->post('/dat-hang', $p)->assertSessionHas('success');
        $this->assertDatabaseCount('chi_tiet_gio_hang', 0);
        $this->assertDatabaseCount('don_hang', 1);
    }

    public function test_payment_evidence_and_terminal_states(): void
    {
        $o = $this->placed('momo');
        $tx = $this->receipt($o, true);
        $o->forceFill(['giao_dich_duoc_chap_nhan_id' => $tx->id, 'trang_thai_thanh_toan' => 'da_thanh_toan', 'da_thanh_toan_at' => now()])->save();
        $s = app(DonHangServiceInterface::class);
        foreach ([TrangThaiDonHang::DANG_CHUAN_BI, TrangThaiDonHang::SAN_SANG, TrangThaiDonHang::HOAN_TAT] as $state) {
            $s->chuyenTrangThai($o, $state, $this->admin, null, $state->value);
        }
        $this->assertSame(TrangThaiDonHang::HOAN_TAT, $o->fresh()->trang_thai);
        try {
            $s->chuyenTrangThai($o, TrangThaiDonHang::DA_HUY, $this->admin, 'cancel', 'new');
            $this->fail();
        } catch (BusinessException) {
            $this->assertDatabaseCount('hoan_tien', 0);
            $this->assertSame(3, SanPham::sole()->so_luong_ton);
        }
    }

    public function test_cleanup_preserves_same_second_quantity_round_trip_and_allows_new_order(): void
    {
        $this->freezeSecond();
        $payload = $this->basket();
        $session = session()->driver();
        $orders = app(DonHangService::class);
        $cart = app(GioHangServiceInterface::class);
        $line = ChiTietGioHang::sole();
        $orders->preview($this->customer, $session, $payload);

        app('db')->transaction(function () use ($orders, $payload, $session, $cart, $line) {
            $orders->taoDonHang($this->customer, $session, $payload);
            $cart->themSanPham($this->customer, $session, $line->san_pham_id, 1);
            $cart->capNhatSoLuong($this->customer, $session, $line->id, 1);
        });

        $this->assertDatabaseHas('chi_tiet_gio_hang', ['id' => $line->id, 'so_luong' => 1]);
        $orders->taoDonHang($this->customer, $session, $payload);
        $this->assertDatabaseCount('chi_tiet_gio_hang', 1);
        $payload['idempotency_key'] = (string) Str::uuid();
        $orders->preview($this->customer, $session, $payload);
        $orders->taoDonHang($this->customer, $session, $payload);
        $this->assertDatabaseCount('don_hang', 2);
        $this->assertDatabaseCount('chi_tiet_gio_hang', 0);
    }

    public function test_cart_warning_is_rendered_as_escaped_text(): void
    {
        $warning = 'Sản phẩm <b>Book</b> & "A"';
        $this->withSession(['cart_warnings' => [$warning]])->get('/gio-hang')
            ->assertOk()->assertSee($warning)->assertDontSee($warning, false);
    }

    public function test_disabled_admin_snapshot_cannot_adjust_stock_or_receive_returns(): void
    {
        $order = $this->placed();
        $order->forceFill(['trang_thai' => 'da_huy', 'bat_dau_giao_at' => now(), 'hinh_thuc_nhan_hang' => 'giao_ky_tuc_xa'])->save();
        User::whereKey($this->admin->id)->update(['trang_thai' => 'vo_hieu_hoa']);
        $operations = [
            fn () => app(TonKhoService::class)->dieuChinh(SanPham::sole(), 1, 'adjust', $this->admin, 'stock'),
            fn () => app(DonHangService::class)->xacNhanTraHang($order, $this->admin),
        ];

        foreach ($operations as $operation) {
            try {
                $operation();
                $this->fail('Disabled admin accepted');
            } catch (BusinessException $error) {
                $this->assertSame(403, $error->httpStatus);
            }
        }
        $this->assertSame(3, SanPham::sole()->so_luong_ton);
        $this->assertNull($order->fresh()->hoan_ton_at);
    }

    public function test_web_route_declarations_are_unique_before_router_overwrites(): void
    {
        $router = app('router');
        $original = $router->getRoutes();
        $collector = new class extends RouteCollection
        {
            public array $declared = [];

            public function add(Route $route)
            {
                $this->declared[] = $route;

                return parent::add($route);
            }
        };

        try {
            $router->setRoutes($collector);
            $router->middleware('web')->group(base_path('routes/web.php'));
        } finally {
            $router->setRoutes($original);
        }

        $seen = [];
        $this->assertNotEmpty($collector->declared);
        foreach ($collector->declared as $route) {
            $keys = [];
            foreach ($route->methods() as $method) {
                $keys[] = $method.' '.$route->getDomain().'/'.$route->uri();
            }
            if ($route->getName()) {
                $keys[] = 'name '.$route->getName();
            }
            foreach ($keys as $key) {
                $this->assertArrayNotHasKey($key, $seen);
                $seen[$key] = true;
            }
            if ($route->getControllerClass()) {
                $this->assertTrue(method_exists($route->getControllerClass(), str_contains($route->getActionName(), '@') ? $route->getActionMethod() : '__invoke'), $route->getActionName());
            }
        }
    }

    public function test_registered_route_names_and_actions(): void
    {
        $seen = [];
        foreach (app('router')->getRoutes() as $route) {
            if ($route->getName()) {
                $this->assertArrayNotHasKey($route->getName(), $seen);
                $seen[$route->getName()] = true;
            }
            foreach ($route->methods() as $method) {
                $key = $method.' '.$route->getDomain().'/'.$route->uri();
                $this->assertArrayNotHasKey($key, $seen);
                $seen[$key] = true;
            }
        }
        foreach (['GET /gio-hang', 'GET /san-pham', 'POST /dat-hang', 'POST /dat-hang/xac-nhan', 'POST /thanh-toan/momo/khoi-tao'] as $key) {
            $this->assertArrayHasKey($key, $seen);
        }
    }

    private function createUser(string $name, string $email, string $role): User
    {
        $user = new User;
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
        $sp = new SanPham;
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
        $coupon = new MaGiamGia;
        $coupon->forceFill([
            'ma' => $code,
            'ten' => "Ưu đãi {$code}",
            'loai_giam_gia' => $type,
            'gia_tri' => $value,
            'gia_tri_don_toi_thieu' => $minOrder,
            'giam_toi_da' => $maxDiscount,
            'gioi_han_su_dung' => 50,
            'bat_dau_at' => Carbon::now()->subDay(),
            'ket_thuc_at' => Carbon::now()->addDays(7),
            'trang_thai' => 'hoat_dong',
        ])->save();

        return $coupon;
    }
}
