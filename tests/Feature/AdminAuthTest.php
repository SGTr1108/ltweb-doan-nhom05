<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/products')->assertRedirect(route('login'));
        $this->get('/admin/categories')->assertRedirect(route('login'));
        $this->get('/admin/courses')->assertRedirect(route('login'));
        $this->get('/admin/coupons')->assertRedirect(route('login'));
    }

    public function test_customer_receives_403_when_accessing_admin_routes(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($customer)->get('/admin')->assertForbidden();
        $this->actingAs($customer)->get('/admin/products')->assertForbidden();
        $this->actingAs($customer)->post('/admin/categories', ['name' => 'Test'])->assertForbidden();
    }

    public function test_admin_can_access_dashboard_and_management_pages(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/products')->assertOk();
        $this->actingAs($admin)->get('/admin/categories')->assertOk();
        $this->actingAs($admin)->get('/admin/courses')->assertOk();
        $this->actingAs($admin)->get('/admin/coupons')->assertOk();
    }

    public function test_registration_always_assigns_customer_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sinh Viên Mới',
            'email' => 'svmoi@ltw01.vn',
            'password' => 'matkhau123',
            'password_confirmation' => 'matkhau123',
            'role' => User::ROLE_ADMIN, // Cố tình gửi role admin
        ]);

        $response->assertRedirect(route('home'));
        $this->assertDatabaseHas('users', [
            'email' => 'svmoi@ltw01.vn',
            'role' => User::ROLE_CUSTOMER,
        ]);
    }
}
