<?php

namespace Tests\Feature;

use App\Contracts\DonHangServiceInterface;
use App\Contracts\GiaoHangServiceInterface;
use App\Contracts\GioHangServiceInterface;
use App\DTOs\MergeResult;
use App\Enums\HinhThucNhanHang;
use App\Models\CauHinhGiaoHang;
use App\Models\DanhGia;
use App\Models\DiaChi;
use App\Models\GioHang;
use App\Models\KhuKyTucXa;
use App\Models\LienHe;
use App\Models\SanPham;
use App\Models\User;
use App\Services\RoutingDistance;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class IntegrationTramTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        Notification::fake();
    }

    public function test_no_simulation_or_demo_routes(): void
    {
        $this->assertFalse(Route::has('products.simulate_purchase'));
        $this->assertFalse(Route::has('products.index'));
        $this->get('/san-pham')->assertViewIs('catalog.index');
        $this->assertFalse(Route::has('cart.index'));
        $this->assertFalse(class_exists('App\Services\DanhGiaPolicy'));
        $this->assertFileDoesNotExist(app_path('Services/DanhGiaPolicy.php'));
    }

    public function test_reset_is_private_single_use_and_expires(): void
    {
        $user = User::factory()->create();
        $this->get('/dang-nhap')->assertSee('/quen-mat-khau');
        $this->post('/quen-mat-khau', ['email' => 'absent@example.test'])->assertRedirect('/quen-mat-khau');
        $message = session('status');
        $this->assertNotEmpty($message);
        $reply = $this->post('/quen-mat-khau', ['email' => $user->email]);
        $reply->assertRedirect('/quen-mat-khau')->assertSessionHas('status', $message);
        $token = Notification::sent($user, ResetPassword::class)->sole()->token;
        $reply->assertDontSee($token);
        $this->assertStringNotContainsString($token, serialize(session()->all()));
        $payload = ['email' => $user->email, 'token' => $token, 'password' => 'New-Example-123', 'password_confirmation' => 'New-Example-123'];
        $this->post('/dat-lai-mat-khau', $payload)->assertRedirect('/dang-nhap');
        $this->assertTrue(Hash::check($payload['password'], $user->fresh()->password));
        $this->post('/dat-lai-mat-khau', $payload)->assertSessionHasErrors('email');
        $payload['token'] = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/dat-lai-mat-khau', $payload)->assertSessionHasErrors('email');
    }

    public function test_disabled_login_and_guest_cart(): void
    {
        $u = User::factory()->create(['password' => 'Example123', 'trang_thai' => 'vo_hieu_hoa']);
        $credentials = ['email' => $u->email, 'password' => 'Example123', 'remember' => '1'];
        $product = SanPham::hoatDong()->whereHas('danhMuc', fn ($q) => $q->hoatDong())->where('so_luong_ton', '>=', 2)->firstOrFail();
        $this->withSession(['guest_cart_items' => [$product->id => 2]])->post('/dang-nhap', $credentials)->assertSessionHasErrors('email')->assertSessionHas('guest_cart_items', [$product->id => 2]);
        $this->assertGuest();
        $u->forceFill(['trang_thai' => 'hoat_dong'])->save();
        $this->post('/dang-nhap', $credentials)->assertRedirect('/')->assertSessionMissing('guest_cart_items');
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['gio_hang_id' => GioHang::where('user_id', $u->id)->firstOrFail()->id, 'san_pham_id' => $product->id, 'so_luong' => 2]);
        $this->assertAuthenticatedAs($u);
    }

    public function test_address_ownership_and_default(): void
    {
        $u = User::factory()->create();
        $data = ['ten_nguoi_nhan' => 'An', 'so_dien_thoai' => '0900000000', 'tinh_thanh' => 'Huế', 'phuong_xa' => 'An', 'dia_chi_chi_tiet' => 'A'];
        $this->actingAs($u)->post('/tai-khoan/dia-chi', $data)->assertSessionHas('success');
        $first = $u->diaChis()->sole();
        $this->assertTrue($first->la_mac_dinh);
        $this->post('/tai-khoan/dia-chi', $data + ['la_mac_dinh' => 1])->assertSessionHas('success');
        $this->assertFalse($first->fresh()->la_mac_dinh);
        $second = $u->diaChiMacDinh()->sole();
        $this->delete('/tai-khoan/dia-chi/'.$second->id)->assertSessionHas('success');
        $this->assertTrue($first->fresh()->la_mac_dinh);
        $this->actingAs(User::factory()->create())->patch('/tai-khoan/dia-chi/'.$first->id.'/mac-dinh')->assertForbidden();
    }

    public function test_contact_role_and_link(): void
    {
        $data = ['ho_ten' => 'An', 'email' => 'an@example.test', 'tieu_de' => 'Tin', 'noi_dung' => 'Chào'];
        $this->actingAs(User::where('vai_tro', 'admin')->firstOrFail())->post('/lien-he', $data)->assertForbidden();
        $u = User::factory()->create();
        $this->actingAs($u)->post('/lien-he', $data)->assertSessionHas('success');
        $this->assertDatabaseHas('lien_he', ['user_id' => $u->id]);
    }

    public function test_delivery_contract_and_ownership(): void
    {
        $u = User::factory()->create();
        $service = app(GiaoHangServiceInterface::class);
        $quote = $service->tinhPhi($u, HinhThucNhanHang::NHAN_TAI_CUA_HANG, null, null);
        $this->assertSame(0, $quote->fee);
        $this->assertTrue($quote->isExpired($quote->expiresAt));
        $this->actingAs($u)->postJson('/api/v1/giao-hang/tinh-phi', ['hinh_thuc_nhan_hang' => 'giao_ky_tuc_xa', 'khu_ky_tuc_xa_id' => 999999])->assertUnprocessable();
        $this->postJson('/api/v1/giao-hang/tinh-phi', ['hinh_thuc_nhan_hang' => 'giao_ngoai_ky_tuc_xa', 'dia_chi_id' => DiaChi::firstOrFail()->id])->assertForbidden();
    }

    public function test_review_privacy_and_policy(): void
    {
        $review = DanhGia::firstOrFail();
        $this->assertTrue(Gate::forUser($review->user)->allows('update', $review));
        $this->getJson('/api/v1/san-pham/'.$review->san_pham_id.'/danh-gia')->assertOk()
            ->assertJsonMissingPath('data.0.chi_tiet_don_id')->assertJsonMissingPath('data.0.user_id');
        $this->actingAs(User::factory()->create())->patchJson('/api/v1/danh-gia/'.$review->id, ['so_sao' => 4])->assertForbidden();
    }

    public function test_render_account_and_auth_views_and_session_change(): void
    {
        foreach (['dang-ky', 'dang-nhap', 'quen-mat-khau', 'dat-lai-mat-khau/example'] as $uri) {
            $this->get('/'.$uri)->assertOk();
        }
        $user = User::factory()->create(['password' => 'Oldpass123']);
        $this->actingAs($user)->get('/tai-khoan')->assertOk();
        $this->get('/tai-khoan/dia-chi')->assertOk();
        $oldToken = $user->remember_token;
        $oldId = session()->getId();
        $this->put('/tai-khoan/doi-mat-khau', ['current_password' => 'Oldpass123', 'password' => 'Newpass123', 'password_confirmation' => 'Newpass123'])->assertSessionHas('success');
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotSame($oldToken, $user->fresh()->remember_token);
        $this->get('/tai-khoan')->assertOk();
    }

    public function test_registration_role_and_login_lifecycle(): void
    {
        $credentials = ['email' => 'role@example.test', 'password' => 'Password123'];
        $this->post('/dang-ky', $credentials + ['name' => 'An', 'password_confirmation' => 'Password123', 'vai_tro' => 'admin'])->assertRedirect('/');
        $this->assertTrue(auth()->user()->laCustomer());
        $token = session()->token();
        $this->post('/dang-xuat')->assertRedirect('/');
        $this->assertGuest();
        $this->assertNotSame($token, session()->token());
        $oldId = session()->getId();
        $this->post('/dang-nhap', $credentials + ['remember' => 'on'])->assertRedirect('/')->assertCookie(auth()->guard()->getRecallerName());
        $this->assertNotSame($oldId, session()->getId());
    }

    public function test_throttle_contact_and_forgot(): void
    {
        $data = ['ho_ten' => 'An', 'email' => 'noaccount@example.test', 'tieu_de' => 'T', 'noi_dung' => 'Xin chào'];
        foreach (['/lien-he', '/quen-mat-khau'] as $uri) {
            for ($i = 0; $i < 5; $i++) {
                $this->post($uri, $data)->assertRedirect();
            }
            $this->post($uri, $data)->assertStatus(429);
        }
        $this->assertSame(5, LienHe::where('email', $data['email'])->count());
    }

    public function test_detail_visibility_related_and_no_duplicate_routes(): void
    {
        $product = SanPham::hoatDong()->firstOrFail();
        $uri = '/san-pham/'.$product->slug;
        $page = $this->get($uri)->assertOk()->assertDontSee('Giả lập')->assertDontSee('placehold.co');
        $related = $page->viewData('relatedProducts');
        $this->assertLessThanOrEqual(4, $related->count());
        $this->assertTrue($related->every(fn ($p) => $p->id !== $product->id && $p->danh_muc_id === $product->danh_muc_id));
        $this->assertSame('catalog.index', Route::getRoutes()->match(Request::create('/san-pham'))->getName());
        $product->danhMuc->update(['trang_thai' => 'ngung_hoat_dong']);
        $this->get($uri)->assertNotFound();
        $this->getJson("/api/v1/san-pham/{$product->id}/danh-gia")->assertNotFound();
    }

    public function test_review_edit_validation_evidence_and_form_fallback(): void
    {
        $review = DanhGia::firstOrFail();
        $uri = '/api/v1/danh-gia/'.$review->id;
        $this->patchJson($uri, ['so_sao' => 4])->assertUnauthorized();
        $this->actingAs($review->user);
        $this->get('/san-pham/'.$review->sanPham->slug)->assertOk()->assertSee('data-review-form', false);
        foreach ([0, 6, 'invalid', 2.5] as $invalid) {
            $this->patchJson($uri, ['so_sao' => $invalid])->assertUnprocessable();
        }
        $this->patchJson($uri, ['so_sao' => 1, 'chi_tiet_don_id' => 999999])->assertOk()
            ->assertJsonPath('data.so_sao', 1)->assertJsonMissingPath('data.chi_tiet_don_id')
            ->assertJsonPath('meta.count', $review->sanPham->danhGias()->count());
        $this->assertEquals($review->chi_tiet_don_id, $review->fresh()->chi_tiet_don_id);
        $this->patch($uri, ['so_sao' => 5])->assertSessionHas('success');
        $this->postJson('/api/v1/san-pham/'.$review->san_pham_id.'/danh-gia', ['so_sao' => 5])->assertConflict();
        $this->assertSame(5, $review->fresh()->so_sao);
    }

    public function test_delivery_disabled_boundary_timeout_and_no_route(): void
    {
        $address = DiaChi::firstOrFail();
        $address->update(['vi_do' => 16.01, 'kinh_do' => 108.01]);
        $config = CauHinhGiaoHang::findOrFail(1);
        $config->update(['vi_do_cua_hang' => 16, 'kinh_do_cua_hang' => 108, 'bat_giao_hang_ngoai' => true,
            'phi_co_ban' => 5000, 'don_gia_moi_km' => 3000, 'khoang_cach_toi_da_met' => 10000]);
        $uri = '/api/v1/giao-hang/tinh-phi';
        $data = ['hinh_thuc_nhan_hang' => 'giao_ngoai_ky_tuc_xa', 'dia_chi_id' => $address->id, 'phi_giao_hang' => 1];
        $this->actingAs($address->user)->postJson($uri, $data)->assertStatus(503);
        $routing = new class extends RoutingDistance
        {
            protected function routeMetres(array $origin, array $destination): ?int
            {
                return Http::timeout(1)->get('https://routing.invalid/test')->json('metres');
            }
        };
        $this->app->instance(RoutingDistance::class, $routing);
        Http::fake(['routing.invalid/*' => Http::sequence()
            ->push(['metres' => 9999])->push(['metres' => 10000])->push(['metres' => 10001])->push([])
            ->pushResponse(Http::failedConnection())]);
        foreach ([9999, 10000] as $metres) {
            $this->postJson($uri, $data)->assertOk()->assertJsonPath('data.khoang_cach_met', $metres)
                ->assertJsonPath('data.phi_giao_hang', 5000 + 3 * $metres);
        }
        $this->postJson($uri, $data)->assertUnprocessable();
        $this->postJson($uri, $data)->assertStatus(503);
        $this->postJson($uri, $data)->assertStatus(503);
        $address->update(['vi_do' => null, 'kinh_do' => null]);
        $this->postJson($uri, $data)->assertUnprocessable();
    }

    public function test_creation_using_isolated_ic07_contract_double(): void
    {
        $fixture = DanhGia::firstOrFail();
        $user = $fixture->user;
        $product = $fixture->sanPham;
        $item = $fixture->chiTietDon;
        $fixture->delete();
        $this->mock(DonHangServiceInterface::class)
            ->shouldReceive('timChiTietDonDaHoanTat')->once()
            ->withArgs(fn ($u, $p) => $u->is($user) && $p->is($product))->andReturn($item);
        $this->actingAs($user)->postJson('/api/v1/san-pham/'.$product->id.'/danh-gia', [
            'so_sao' => 5, 'user_id' => 99999, 'chi_tiet_don_id' => 99999, 'noi_dung' => 'Bài đọc tốt',
        ])->assertCreated()->assertJsonMissingPath('data.user_id')->assertJsonMissingPath('data.chi_tiet_don_id');
        $this->assertDatabaseHas('danh_gia', ['user_id' => $user->id, 'san_pham_id' => $product->id, 'chi_tiet_don_id' => $item->id]);
    }

    public function test_available_ic01_receives_guest_session_only_for_customer(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);
        $admin = User::where('vai_tro', 'admin')->firstOrFail();
        $admin->update(['password' => 'Password123']);
        $this->mock(GioHangServiceInterface::class)
            ->shouldReceive('hopNhatGioKhach')->once()
            ->withArgs(fn ($u, $session) => $u->is($user) && $session->get('guest_cart_items') === [7 => 2])
            ->andReturn(new MergeResult(null, [], [], false));
        $this->withSession(['guest_cart_items' => [7 => 2]])->post('/dang-nhap', ['email' => $admin->email, 'password' => 'Password123'])->assertRedirect('/admin');
        $this->post('/dang-xuat');
        $this->withSession(['guest_cart_items' => [7 => 2]])->post('/dang-nhap', ['email' => $user->email, 'password' => 'Password123'])->assertRedirect('/');
    }

    public function test_quote_ttl_config_and_untrusted_fee(): void
    {
        config(['bookstore.delivery.quote_ttl_minutes' => 7]);
        $this->freezeTime();
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/giao-hang/tinh-phi', [
            'hinh_thuc_nhan_hang' => 'nhan_tai_cua_hang', 'phi_giao_hang' => 999,
        ])->assertOk()->assertJsonPath('data.phi_giao_hang', 0)
            ->assertJsonPath('data.het_han_luc', now()->addMinutes(7)->format(DATE_ATOM));
        $area = KhuKyTucXa::firstOrFail();
        $area->update(['trang_thai' => false]);
        $this->postJson('/api/v1/giao-hang/tinh-phi', [
            'hinh_thuc_nhan_hang' => 'giao_ky_tuc_xa', 'khu_ky_tuc_xa_id' => $area->id,
        ])->assertUnprocessable();
    }

    public function test_old_session_rejected_after_password_rotation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/tai-khoan')->assertOk();
        $oldHash = $user->password;
        $user->update(['password' => 'Updated123']);
        $this->withSession(['password_hash_web' => $oldHash])->get('/tai-khoan')->assertRedirect();
        $this->assertGuest();
    }

    public function test_review_html_errors_and_no_implicit_purchase(): void
    {
        $review = DanhGia::firstOrFail();
        $this->actingAs($review->user)->patch('/api/v1/danh-gia/'.$review->id, ['so_sao' => 0])->assertSessionHasErrors('so_sao');
        $this->assertTrue(app()->bound(DonHangServiceInterface::class));
        $this->assertNull(app(DonHangServiceInterface::class)->timChiTietDonDaHoanTat(User::factory()->create(), $review->sanPham));
        $this->get('/san-pham/'.$review->sanPham->slug)->assertDontSee('Giả lập');
    }

    public function test_reselecting_default_is_idempotent(): void
    {
        $address = DiaChi::where('la_mac_dinh', true)->firstOrFail();
        $this->actingAs($address->user)->patch('/tai-khoan/dia-chi/'.$address->id.'/mac-dinh')->assertSessionHas('success');
        $this->assertTrue($address->fresh()->la_mac_dinh);
    }

    public function test_default_quote_ttl_and_server_expiry_boundary(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $method = HinhThucNhanHang::NHAN_TAI_CUA_HANG;
        $expected = now()->toImmutable()->addMinutes(15);

        $quote = app(GiaoHangServiceInterface::class)->tinhPhi($user, $method, null, null);
        $this->assertEquals($expected, $quote->expiresAt);
        $this->assertFalse($quote->isExpired($expected->subSecond()));
        $this->assertTrue($quote->isExpired($expected));
        $this->assertTrue($quote->isExpired($expected->addSecond()));

        $this->actingAs($user)->postJson('/api/v1/giao-hang/tinh-phi', [
            'hinh_thuc_nhan_hang' => $method->value,
            'het_han_luc' => $expected->addDay()->format(DATE_ATOM),
        ])->assertOk()->assertJsonPath('data.het_han_luc', $expected->format(DATE_ATOM));
    }

    public function test_reset_notification_failure_has_same_public_response(): void
    {
        $uri = '/quen-mat-khau';
        $this->post($uri, ['email' => 'missing@example.test'])->assertRedirect($uri);
        $status = session('status');
        $user = User::factory()->create();
        Password::shouldReceive('sendResetLink')->once()->andThrow(new \RuntimeException('Notification unavailable'));

        $this->post($uri, ['email' => $user->email])
            ->assertRedirect($uri)->assertSessionHas('status', $status)->assertSessionHasNoErrors();
    }

    public function test_forgot_requests_do_not_exhaust_reset_submission_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/quen-mat-khau', ['email' => 'missing@example.test'])->assertRedirect();
        }
        $this->post('/dat-lai-mat-khau', [])->assertSessionHasErrors(['email', 'password', 'token']);
    }
}
