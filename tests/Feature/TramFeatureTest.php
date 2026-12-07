<?php

namespace Tests\Feature;

use App\Models\DiaChi;
use App\Models\KhuKyTucXa;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TramFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_customer_can_register_and_logout(): void
    {
        $response = $this->post('/dang-ky', [
            'name' => 'Sinh Viên Test',
            'email' => 'svtest@example.test',
            'so_dien_thoai' => '0901234567',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'svtest@example.test',
            'vai_tro' => 'customer',
        ]);

        $this->post('/dang-xuat')->assertRedirect('/');
        $this->assertGuest();
    }

       public function test_customer_can_update_profile_and_change_password(): void
    {
        $user = User::where('email', 'customer1@example.test')->firstOrFail();
        $user->update(['password' => Hash::make('OldPass123')]);

        $this->actingAs($user)
            ->put('/tai-khoan', [
                'name' => 'Tên Đã Cập Nhật',
                'so_dien_thoai' => '0911223344',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Tên Đã Cập Nhật',
        ]);

        $this->actingAs($user)
            ->put('/tai-khoan/doi-mat-khau', [
                'current_password' => 'wrong-password',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put('/tai-khoan/doi-mat-khau', [
                'current_password' => 'OldPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));
    }


    public function test_user_cannot_modify_or_delete_other_user_address(): void
    {
        $owner = User::where('email', 'customer1@example.test')->firstOrFail();
        $intruder = User::where('email', 'customer2@example.test')->firstOrFail();
        $address = DiaChi::where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($intruder)
            ->put("/tai-khoan/dia-chi/{$address->id}", [
                'ten_nguoi_nhan' => 'Hacker',
                'so_dien_thoai' => '0900000000',
                'dia_chi_chi_tiet' => '123 ABC',
                'phuong_xa' => 'Hòa Khánh',
                'tinh_thanh' => 'Đà Nẵng',
            ])
            ->assertForbidden();

        $this->actingAs($intruder)
            ->delete("/tai-khoan/dia-chi/{$address->id}")
            ->assertForbidden();
    }

    public function test_guest_can_view_product_detail_and_submit_contact(): void
    {
        $product = SanPham::where('trang_thai', 'hoat_dong')->firstOrFail();

        $this->get("/san-pham/{$product->slug}")
            ->assertOk()
            ->assertSee($product->ten);

        $this->post('/lien-he', [
            'ho_ten' => 'Khách Vãng Lai',
            'email' => 'guest@example.test',
            'tieu_de' => 'Hỏi về giáo trình',
            'noi_dung' => 'Cửa hàng còn giáo trình Toán cao cấp không ạ?',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('lien_he', [
            'email' => 'guest@example.test',
            'trang_thai' => 'moi',
        ]);
    }

    public function test_user_without_completed_order_cannot_review_product(): void
    {
        $user = User::where('email', 'customer5@example.test')->firstOrFail();
        $product = SanPham::where('trang_thai', 'hoat_dong')->firstOrFail();

        $this->actingAs($user)
            ->postJson("/api/v1/san-pham/{$product->id}/danh-gia", [
                'so_sao' => 5,
                'noi_dung' => 'Đánh giá thử khi chưa mua',
            ])
            ->assertForbidden();
    }

    public function test_delivery_quote_api_calculates_pickup_and_dorm_fee(): void
    {
        $user = User::where('email', 'customer1@example.test')->firstOrFail();
        $ktx = KhuKyTucXa::where('trang_thai', 1)->firstOrFail();

        $this->actingAs($user)
            ->postJson('/api/v1/giao-hang/tinh-phi', [
                'hinh_thuc_nhan_hang' => 'nhan_tai_cua_hang',
            ])
            ->assertOk()
            ->assertJsonPath('data.phi_giao_hang', 0);

        $this->actingAs($user)
            ->postJson('/api/v1/giao-hang/tinh-phi', [
                'hinh_thuc_nhan_hang' => 'giao_ky_tuc_xa',
                'khu_ky_tuc_xa_id' => $ktx->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.phi_giao_hang', (int) $ktx->phi_giao_hang);
    }
}