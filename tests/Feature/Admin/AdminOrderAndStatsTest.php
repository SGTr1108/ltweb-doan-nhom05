<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\HinhThucNhanHang;
use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDonHang;
use App\Enums\TrangThaiThanhToan;
use App\Models\ChiTietDon;
use App\Models\DanhMuc;
use App\Models\DonHang;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminOrderAndStatsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $admin = new User;
        $admin->forceFill([
            'name' => 'Admin Stats',
            'email' => 'admin.stats@test.local',
            'password' => Hash::make('LTW01@Test123'),
            'vai_tro' => 'admin',
            'trang_thai' => 'hoat_dong',
            'email_verified_at' => now(),
        ])->save();
        $this->admin = $admin;

        $customer = new User;
        $customer->forceFill([
            'name' => 'Customer Stats',
            'email' => 'customer.stats@test.local',
            'password' => Hash::make('LTW01@Test123'),
            'vai_tro' => 'customer',
            'trang_thai' => 'hoat_dong',
            'email_verified_at' => now(),
        ])->save();
        $this->customer = $customer;
    }

    public function test_admin_can_transition_order_status_and_blocks_invalid_transition(): void
    {
        $order = $this->createOrder('DH-TEST-01', TrangThaiDonHang::CHO_XAC_NHAN, TrangThaiThanhToan::CHUA_THANH_TOAN, 120000);

        // Không thể nhảy cóc từ cho_xac_nhan sang hoan_tat
        $this->actingAs($this->admin)->patch("/admin/don-hang/{$order->id}/trang-thai", [
            'operation_id' => (string) Str::uuid(),
            'trang_thai_moi' => TrangThaiDonHang::HOAN_TAT->value,
        ])->assertSessionHas('error');

        $this->actingAs($this->admin)->patch("/admin/don-hang/{$order->id}/trang-thai", [
            'operation_id' => (string) Str::uuid(),
            'trang_thai_moi' => TrangThaiDonHang::DANG_CHUAN_BI->value,
            'ly_do' => 'Đã tiếp nhận đơn',
        ])->assertSessionHas('success');

        $this->assertSame(TrangThaiDonHang::DANG_CHUAN_BI, $order->fresh()->trang_thai);
        $this->assertDatabaseHas('lich_su_trang_thai_don', [
            'don_hang_id' => $order->id,
            'trang_thai_cu' => TrangThaiDonHang::CHO_XAC_NHAN->value,
            'trang_thai_moi' => TrangThaiDonHang::DANG_CHUAN_BI->value,
            'nguon_thuc_hien' => 'admin',
        ]);
    }

    public function test_api_stats_counts_only_completed_paid_or_zero_orders_and_low_stock(): void
    {
        $dm = DanhMuc::create(['ten' => 'Văn phòng phẩm', 'slug' => 'vpp']);
        $lowSp = new SanPham([
            'danh_muc_id' => $dm->id,
            'ma_san_pham' => 'VPP-LOW',
            'ten' => 'Bút bi tồn thấp',
            'slug' => 'but-bi-ton-thap',
            'gia_ban' => 10000,
        ]);
        $lowSp->so_luong_ton = 3;
        $lowSp->save();

        $completedOrder = $this->createOrder('DH-DONE-01', TrangThaiDonHang::HOAN_TAT, TrangThaiThanhToan::DA_THANH_TOAN, 150000);
        $this->createOrder('DH-CANCEL-01', TrangThaiDonHang::DA_HUY, TrangThaiThanhToan::CHUA_THANH_TOAN, 900000);
        $this->createOrder('DH-PENDING-01', TrangThaiDonHang::CHO_XAC_NHAN, TrangThaiThanhToan::CHUA_THANH_TOAN, 50000);

        $ct = new ChiTietDon;
        $ct->forceFill([
            'don_hang_id' => $completedOrder->id,
            'san_pham_id' => $lowSp->id,
            'ten_san_pham_snapshot' => $lowSp->ten,
            'don_gia' => 10000,
            'so_luong' => 4,
            'thanh_tien' => 40000,
        ])->save();

        $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/thong-ke')
            ->assertOk()
            ->assertJsonPath('data.chi_so.doanh_thu', 150000)
            ->assertJsonPath('data.chi_so.don_hoan_tat', 1)
            ->assertJsonPath('data.chi_so.don_cho_xac_nhan', 1)
            ->assertJsonPath('data.chi_so.ton_kho_thap', 1);

        $this->actingAs($this->admin)->get('/admin/thong-ke/ban-chay')
            ->assertOk()
            ->assertSee('Bút bi tồn thấp');
    }

    private function createOrder(
        string $code,
        TrangThaiDonHang $status,
        TrangThaiThanhToan $paymentStatus,
        int $total
    ): DonHang {
        $order = new DonHang;
        $order->forceFill([
            'ma_don_hang' => $code,
            'user_id' => $this->customer->id,
            'ten_nguoi_nhan' => 'Nguyễn Sinh Viên',
            'so_dien_thoai_nhan' => '0905123456',
            'hinh_thuc_nhan_hang' => HinhThucNhanHang::NHAN_TAI_CUA_HANG,
            'dia_chi_nhan_snapshot' => 'Nhận tại quầy sách B1',
            'phuong_thuc_thanh_toan' => PhuongThucThanhToan::COD,
            'tong_tien_hang' => $total,
            'tong_thanh_toan' => $total,
            'trang_thai' => $status,
            'trang_thai_thanh_toan' => $paymentStatus,
            'hoan_tat_at' => $status === TrangThaiDonHang::HOAN_TAT ? now() : null,
            'idempotency_key' => 'key_'.$code,
            'request_hash' => hash('sha256', $code),
        ])->save();

        return $order;
    }
}
