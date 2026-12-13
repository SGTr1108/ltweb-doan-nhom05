<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\LoaiBienDongTonKho;
use App\Enums\LoaiGiamGia;
use App\Models\CauHinhGiaoHang;
use App\Models\DanhMuc;
use App\Models\HocPhan;
use App\Models\KhuKyTucXa;
use App\Models\MaGiamGia;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminCatalogAndPromoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $user = new User;
        $user->forceFill([
            'name' => 'Admin Test',
            'email' => 'admin.crud@test.local',
            'password' => Hash::make('LTW01@Test123'),
            'vai_tro' => 'admin',
            'trang_thai' => 'hoat_dong',
            'email_verified_at' => now(),
        ])->save();
        $this->admin = $user;
    }

    private function checkDelete(string $resource, int $id): void
    {
        $page = $this->get('/admin/'.$resource)->assertOk()->assertDontSee('onsubmit=', false);
        $this->assertMatchesRegularExpression('~<form action="'.preg_quote(route("admin.$resource.destroy", $id), '~').'"[^>]*data-confirm-delete="[^"]+">(?:(?!</form>).)*name="_token"(?:(?!</form>).)*name="_method" value="DELETE"~s', $page->getContent());
    }

    public function test_danh_muc_crud_and_delete_protection(): void
    {
        $this->actingAs($this->admin)->post('/admin/danh-muc', [
            'ten' => 'Giáo trình CNTT',
            'trang_thai' => 'hoat_dong',
        ])->assertRedirect(route('admin.danh-muc.index'));

        $dm = DanhMuc::where('slug', 'giao-trinh-cntt')->firstOrFail();

        SanPham::create([
            'danh_muc_id' => $dm->id,
            'ma_san_pham' => 'SP-TEST-01',
            'ten' => 'Giáo trình Laravel',
            'slug' => 'giao-trinh-laravel',
            'gia_ban' => 65000,
        ]);

        $this->actingAs($this->admin)->delete("/admin/danh-muc/{$dm->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('danh_muc', ['id' => $dm->id]);
    }

    public function test_hoc_phan_and_san_pham_crud_with_stock_log_and_upload(): void
    {
        Storage::fake('public');

        $dm = DanhMuc::create(['ten' => 'Sách học phần', 'slug' => 'sach-hoc-phan']);
        $this->actingAs($this->admin)->post('/admin/hoc-phan', [
            'ma_hoc_phan' => 'int3306',
            'ten' => 'Thiết kế và Lập trình Web',
            'trang_thai' => 'hoat_dong',
        ])->assertRedirect(route('admin.hoc-phan.index'));

        $hp = HocPhan::where('ma_hoc_phan', 'INT3306')->firstOrFail();

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('book.png', $pngBytes);

        $this->actingAs($this->admin)->post('/admin/san-pham', [
            'danh_muc_id' => $dm->id,
            'ma_san_pham' => 'gt-web-01',
            'ten' => 'Giáo trình LTW01',
            'gia_ban' => 75000,
            'so_luong_ton' => 10,
            'trang_thai' => 'hoat_dong',
            'hinh_anh' => $file,
            'hoc_phan_ids' => [$hp->id],
        ])->assertRedirect(route('admin.san-pham.index'));

        $sp = SanPham::where('ma_san_pham', 'GT-WEB-01')->firstOrFail();
        $this->assertSame(10, $sp->so_luong_ton);
        $this->assertTrue($sp->hocPhans->contains($hp));
        Storage::disk('public')->assertExists($sp->hinh_anh);
        $this->assertDatabaseHas('bien_dong_ton_kho', [
            'san_pham_id' => $sp->id,
            'loai_bien_dong' => LoaiBienDongTonKho::KHOI_TAO->value,
            'ton_truoc' => 0,
            'ton_sau' => 10,
        ]);

        // Điều chỉnh giảm quá tồn kho bị chặn
        $this->actingAs($this->admin)->post("/admin/san-pham/{$sp->id}/ton-kho", [
            'operation_id' => (string) Str::uuid(),
            'so_luong_thay_doi' => -20,
            'ly_do' => 'Kiểm kê thiếu',
        ])->assertSessionHas('error');

        // Điều chỉnh hợp lệ +5
        $this->actingAs($this->admin)->post("/admin/san-pham/{$sp->id}/ton-kho", [
            'operation_id' => (string) Str::uuid(),
            'so_luong_thay_doi' => 5,
            'ly_do' => 'Nhập bổ sung',
        ])->assertSessionHas('success');

        $this->assertSame(15, $sp->fresh()->so_luong_ton);
        DB::enableQueryLog();
        $this->get(route('admin.san-pham.edit', $sp))->assertOk()->assertSee('<option value="'.$hp->id.'" selected>', false)->assertSee('INT3306');
        $queries = collect(DB::getQueryLog())->pluck('query');
        $this->assertCount(1, $queries->filter(fn ($sql) => str_contains($sql, 'from "bien_dong_ton_kho"')));
        $this->checkDelete('san-pham', $sp->id);
        $this->checkDelete('hoc-phan', $hp->id);
        $this->checkDelete('danh-muc', $dm->id);
    }

    public function test_ma_giam_gia_and_delivery_settings_validation(): void
    {
        $this->actingAs($this->admin)->post('/admin/ma-giam-gia', [
            'ma' => 'sv20k',
            'ten' => 'Giảm 20k',
            'loai_giam_gia' => LoaiGiamGia::CO_DINH->value,
            'gia_tri' => 20000,
            'giam_toi_da' => 5000, // Phải tự xóa null để khớp chk_mgg_loai_gia_tri
            'gia_tri_don_toi_thieu' => 100000,
            'bat_dau_at' => now()->format('Y-m-d\TH:i'),
            'ket_thuc_at' => now()->addDays(7)->format('Y-m-d\TH:i'),
            'trang_thai' => 'hoat_dong',
        ])->assertRedirect(route('admin.ma-giam-gia.index'));

        $mgg = MaGiamGia::where('ma', 'SV20K')->firstOrFail();
        $this->assertNull($mgg->giam_toi_da);

        $this->actingAs($this->admin)->patch("/admin/ma-giam-gia/{$mgg->id}/trang-thai");
        $this->assertSame('vo_hieu_hoa', $mgg->fresh()->trang_thai);

        $this->actingAs($this->admin)->post('/admin/khu-ky-tuc-xa', [
            'ma_khu' => 'ktx-a',
            'ten_khu' => 'Ký túc xá Khu A',
            'dia_chi' => 'Liên Chiểu, Đà Nẵng',
            'phi_giao_hang' => 5000,
            'trang_thai' => '1',
        ])->assertRedirect(route('admin.khu-ky-tuc-xa.index'));
        $this->assertDatabaseHas('khu_ky_tuc_xa', ['ma_khu' => 'KTX-A']);

        // Bật giao hàng ngoài mà thiếu tọa độ phải báo lỗi validation
        $this->actingAs($this->admin)->put('/admin/cau-hinh-giao-hang', [
            'ten_cua_hang' => 'Quầy sách ĐHSP',
            'dia_chi_cua_hang' => '459 Tôn Đức Thắng',
            'phi_co_ban' => 5000,
            'don_gia_moi_km' => 3000,
            'phi_toi_thieu' => 10000,
            'khoang_cach_toi_da_met' => 10000,
            'bat_giao_hang_ngoai' => '1',
        ])->assertSessionHasErrors(['vi_do_cua_hang', 'kinh_do_cua_hang']);

        $this->actingAs($this->admin)->put('/admin/cau-hinh-giao-hang', [
            'ten_cua_hang' => 'Quầy sách ĐHSP',
            'dia_chi_cua_hang' => '459 Tôn Đức Thắng',
            'vi_do_cua_hang' => '16.0604000',
            'kinh_do_cua_hang' => '108.1591000',
            'phi_co_ban' => 5000,
            'don_gia_moi_km' => 3000,
            'phi_toi_thieu' => 10000,
            'khoang_cach_toi_da_met' => 10000,
            'bat_giao_hang_ngoai' => '1',
        ])->assertRedirect(route('admin.cau-hinh-giao-hang.index'));

        $this->assertTrue(CauHinhGiaoHang::hienTai()->bat_giao_hang_ngoai);
        $this->checkDelete('ma-giam-gia', $mgg->id);
        $this->checkDelete('khu-ky-tuc-xa', KhuKyTucXa::where('ma_khu', 'KTX-A')->firstOrFail()->id);
    }
}
