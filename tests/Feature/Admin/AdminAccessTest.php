<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_is_redirected_from_admin_web_and_401_on_api(): void
    {
        $this->get('/admin')->assertRedirect('/dang-nhap');
        $this->getJson('/api/v1/admin/thong-ke')->assertStatus(401);
    }

    public function test_customer_and_inactive_admin_receive_403(): void
    {
        $customer = $this->makeUser('customer@test.local', 'customer', 'hoat_dong');
        $inactiveAdmin = $this->makeUser('inactive@test.local', 'admin', 'vo_hieu_hoa');

        $this->actingAs($customer)->get('/admin')->assertStatus(403);
        $this->actingAs($customer)->getJson('/api/v1/admin/thong-ke')->assertStatus(403);
        $this->actingAs($inactiveAdmin)->get('/admin')->assertStatus(403);
    }

    public function test_active_admin_can_access_all_admin_pages_and_stats_api(): void
    {
        $admin = $this->makeUser('admin@test.local', 'admin', 'hoat_dong');

        foreach ([
            '/admin',
            '/admin/danh-muc',
            '/admin/hoc-phan',
            '/admin/san-pham',
            '/admin/ma-giam-gia',
            '/admin/khu-ky-tuc-xa',
            '/admin/cau-hinh-giao-hang',
            '/admin/don-hang',
            '/admin/giao-dich',
            '/admin/thong-ke/doanh-thu',
            '/admin/thong-ke/ban-chay',
            '/admin/thong-ke/ton-kho-thap',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($admin)
            ->getJson('/api/v1/admin/thong-ke')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'tu_ngay',
                    'den_ngay',
                    'chi_so' => ['doanh_thu', 'don_hoan_tat', 'don_cho_xac_nhan', 'ton_kho_thap'],
                    'doanh_thu_theo_ngay',
                ],
            ]);
    }

    private function makeUser(string $email, string $role, string $status): User
    {
        $user = new User();
        $user->forceFill([
            'name' => 'Test User',
            'email' => $email,
            'password' => Hash::make('LTW01@Test123'),
            'vai_tro' => $role,
            'trang_thai' => $status,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
