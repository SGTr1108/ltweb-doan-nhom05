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
use App\Models\GiaoDichThanhToan;
use App\Models\HoanTien;
use App\Models\SanPham;
use App\Models\User;
use App\Services\Admin\ProductImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
        DB::enableQueryLog();
        $this->get('/admin/don-hang/'.$order->id)->assertOk()->assertSee('dang_chuan_bi');
        $queries = collect(DB::getQueryLog())->pluck('query');
        $this->assertCount(1, $queries->filter(fn ($sql) => str_contains($sql, 'from "lich_su_trang_thai_don"')));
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

        $disk = Storage::fake('public');
        $snapshot = 'products/'.str_repeat('a', 40).'.jpg';
        $disk->put($snapshot, 'historical image');
        $ct = new ChiTietDon;
        $ct->forceFill([
            'don_hang_id' => $completedOrder->id,
            'san_pham_id' => $lowSp->id,
            'ten_san_pham_snapshot' => $lowSp->ten,
            'hinh_anh_snapshot' => $snapshot,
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

        DB::transaction(fn () => app(ProductImages::class)->retire($snapshot));
        $disk->assertExists($snapshot);
        $this->actingAs($this->admin)->get('/admin/thong-ke/ban-chay')
            ->assertOk()
            ->assertSee('Bút bi tồn thấp');
    }

    private function receipt(string $code = 'TX-BOOK', string $state = 'thanh_cong'): GiaoDichThanhToan
    {
        $order = $this->createOrder('O-'.$code, TrangThaiDonHang::HOAN_TAT, TrangThaiThanhToan::DA_THANH_TOAN, 92000);

        return GiaoDichThanhToan::forceCreate([
            'don_hang_id' => $order->id, 'ma_giao_dich' => $code, 'phuong_thuc' => 'momo', 'ma_yeu_cau' => 'R-'.$code,
            'so_tien_yeu_cau' => 92000, 'so_tien_thuc_thu' => $state === 'thanh_cong' ? 92000 : 0, 'trang_thai' => $state,
            'du_lieu_doi_tac' => ['private' => 'hidden-provider-data'],
        ]);
    }

    public function test_transaction_search_literal_filters_and_page(): void
    {
        $this->receipt('TX-%_!');
        $this->receipt('TX-OTHER', 'that_bai');
        for ($i = 0; $i < 16; $i++) {
            $this->receipt('TX-LIST-'.$i);
        }
        $this->actingAs($this->admin);

        $this->get('/admin/giao-dich?q=LIST-14')->assertSee('TX-LIST-14')->assertDontSee('TX-OTHER');
        $this->get('/admin/giao-dich?q=UNKNOWN')->assertViewHas('giaoDichs', fn ($rows) => $rows->total() === 0);
        $this->get('/admin/giao-dich?q='.urlencode('%_!'))->assertSee('TX-%_!')->assertViewHas('giaoDichs', fn ($rows) => $rows->total() === 1);
        $this->get('/admin/giao-dich?trang_thai=that_bai')->assertSee('TX-OTHER')->assertDontSee('TX-LIST');
        $this->get('/admin/giao-dich?q=LIST&trang_thai=thanh_cong&page=2')->assertViewHas('giaoDichs', fn ($rows) => $rows->total() === 16 && $rows->count() === 1 && str_contains($rows->previousPageUrl(), 'q=LIST'))->assertSee('TX-LIST-0');
    }

    public function test_transaction_without_refund(): void
    {
        $tx = $this->receipt();
        $this->actingAs($this->admin)->get('/admin/giao-dich/'.$tx->id)->assertOk()->assertSee('<code>TX-BOOK</code>', false)->assertSee('Chưa có yêu cầu hoàn tiền')->assertDontSee('hidden-provider-data');
    }

    public function test_transaction_refund_details_read_only(): void
    {
        $tx = $this->receipt();
        foreach ([1, 2] as $id) {
            HoanTien::forceCreate(['giao_dich_thanh_toan_id' => $tx->id, 'ma_hoan_tien' => 'RF'.$id, 'khoa_nghiep_vu' => 'internal-key-'.$id, 'ma_yeu_cau' => 'req'.$id, 'so_tien_yeu_cau' => 12000 * $id, 'so_tien_da_hoan' => $id === 1 ? 12000 : 0, 'trang_thai' => $id === 1 ? 'thanh_cong' : 'cho_xu_ly', 'ly_do' => 'fixture', 'loai_ly_do' => 'huy_don', 'nguoi_yeu_cau_id' => $id === 1 ? $this->admin->id : null, 'yeu_cau_luc' => now(), 'du_lieu_doi_tac' => ['raw' => 'hidden-provider-data']]);
        }
        $snapshot = fn () => [$tx->fresh()->getRawOriginal(), $tx->donHang()->first()->getRawOriginal(), $tx->hoanTiens()->orderBy('id')->get()->map->getRawOriginal()->all()];
        $before = $snapshot();
        $this->actingAs($this->admin)->get('/admin/giao-dich')->assertSee('TX-BOOK');
        $this->get('/admin/giao-dich/'.$tx->id)->assertOk()->assertSee('92.000')->assertSee('24.000')->assertSee('12.000')->assertSee('Đã hoàn')->assertSee('Admin Stats')->assertSee('Hệ thống')->assertDontSee('hidden-provider-data')->assertDontSee('internal-key');
        $this->assertSame($before, $snapshot());
    }

    public function test_transaction_denials(): void
    {
        $tx = $this->receipt();
        $disabled = User::factory()->create(['vai_tro' => 'admin', 'trang_thai' => 'vo_hieu_hoa']);
        foreach (['/admin/giao-dich', '/admin/giao-dich/'.$tx->id] as $url) {
            auth()->logout();
            $this->get($url)->assertRedirect('/dang-nhap');
            $this->actingAs($this->customer)->get($url)->assertForbidden();
            $this->actingAs($disabled)->get($url)->assertForbidden();
        }
    }

    public function test_revenue_vietnam_grouping_and_api(): void
    {
        foreach (['2026-12-31 16:59:59', '2026-12-31 17:00:00', '2027-01-01 17:00:00', '2027-01-01 17:01:00'] as $i => $date) {
            $this->createOrder('OK'.$i, TrangThaiDonHang::HOAN_TAT, TrangThaiThanhToan::DA_THANH_TOAN, 10001 + $i)->forceFill(['hoan_tat_at' => $date])->save();
        }
        foreach ([TrangThaiThanhToan::DA_HOAN_TIEN, TrangThaiThanhToan::CHUA_THANH_TOAN, TrangThaiThanhToan::DA_THANH_TOAN] as $i => $pay) {
            $this->createOrder('OUT'.$i, $i === 2 ? TrangThaiDonHang::DA_HUY : TrangThaiDonHang::HOAN_TAT, $pay, 99999)->forceFill(['hoan_tat_at' => '2027-01-01 17:00:00'])->save();
        }
        $query = '?tu_ngay=2026-12-31&den_ngay=2027-01-02';
        $page = $this->actingAs($this->admin)->get('/admin/thong-ke/doanh-thu'.$query);
        $api = $this->getJson('/api/v1/admin/thong-ke'.$query);
        $daily = [['ngay' => '2026-12-31', 'so_don' => 1, 'doanh_thu' => 10001], ['ngay' => '2027-01-01', 'so_don' => 1, 'doanh_thu' => 10002], ['ngay' => '2027-01-02', 'so_don' => 2, 'doanh_thu' => 20007]];
        $api->assertOk()->assertJsonPath('data.chi_so.doanh_thu', 40010)->assertJsonPath('data.chi_so.don_hoan_tat', 4)->assertJsonPath('data.doanh_thu_theo_ngay', $daily)->assertJsonMissingPath('data.doanh_thu_theo_thang');
        $page->assertOk()->assertViewHas('monthly', fn ($rows) => $rows->all() === [['thang' => '2026-12', 'so_don' => 1, 'doanh_thu' => 10001], ['thang' => '2027-01', 'so_don' => 3, 'doanh_thu' => 30009]])->assertSee('30.009')->assertSee(json_encode($daily))->assertDontSee('cdn.jsdelivr.net/npm/chart')->assertDontSee('<script>', false);
        $this->assertSame(2, substr_count($page->getContent(), 'data-revenue='));
        $this->get('/admin/thong-ke/doanh-thu?tu_ngay=2027-01-01&den_ngay=2027-01-01')->assertViewHas('series', fn ($s) => $s->all() === [$daily[1]]);
    }

    public function test_zero_order_counts_once_without_revenue(): void
    {
        $this->createOrder('ZERO', TrangThaiDonHang::HOAN_TAT, TrangThaiThanhToan::KHONG_CAN_THANH_TOAN, 0);
        $this->actingAs($this->admin)->get('/admin/thong-ke/doanh-thu')->assertViewHas('monthly', fn ($rows) => $rows->sole()['so_don'] === 1 && $rows->sole()['doanh_thu'] === 0);
    }

    public function test_revenue_empty_and_invalid(): void
    {
        $url = '/admin/thong-ke/doanh-thu';
        $this->actingAs($this->admin)->get($url.'?tu_ngay=2026-02-01&den_ngay=2026-01-01')->assertSessionHasErrors('den_ngay');
        $this->get($url.'?den_ngay=2020-02-29')->assertOk()->assertViewHas('from', '2020-01-31')->assertViewHas('monthly', fn ($s) => $s->isEmpty())->assertDontSee('<canvas', false)->assertDontSee('chart.umd');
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
