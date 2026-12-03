<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_category_crud_and_delete_protection(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', [
            'name' => 'Sách Ngoại Ngữ',
            'description' => 'Tài liệu tiếng Anh chuyên ngành',
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::where('slug', 'sach-ngoai-ngu')->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/categories/{$category->id}", [
            'name' => 'Sách Ngoại Ngữ Updated',
            'slug' => 'sach-ngoai-ngu-updated',
            'description' => 'Mô tả mới',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'slug' => 'sach-ngoai-ngu-updated']);

        // Gắn sản phẩm để kiểm tra chặn xóa danh mục đang có sản phẩm
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Từ điển IT',
            'slug' => 'tu-dien-it',
            'price' => 45000,
            'stock' => 15,
            'low_stock_threshold' => 5,
        ]);

        $this->actingAs($this->admin)->delete("/admin/categories/{$category->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $product->delete();

        $this->actingAs($this->admin)->delete("/admin/categories/{$category->id}")
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_course_crud_and_delete_protection(): void
    {
        $this->actingAs($this->admin)->post('/admin/courses', [
            'code' => 'int3306',
            'name' => 'Thiết kế và Lập trình Web',
            'department' => 'CNTT',
        ])->assertRedirect(route('admin.courses.index'));

        $course = Course::where('code', 'INT3306')->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/courses/{$course->id}", [
            'code' => 'INT3306',
            'name' => 'Lập trình Web Nâng Cao',
            'department' => 'Khoa CNTT',
        ])->assertRedirect(route('admin.courses.index'));

        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Lập trình Web Nâng Cao']);

        $this->actingAs($this->admin)->delete("/admin/courses/{$course->id}")
            ->assertRedirect(route('admin.courses.index'));
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_product_crud_with_image_and_order_delete_protection(): void
    {
        $category = Category::create(['name' => 'Giáo trình', 'slug' => 'giao-trinh']);
        $course = Course::create(['code' => 'INT2211', 'name' => 'Cơ sở dữ liệu', 'slug' => 'csdl']);

        // Dùng chuỗi PNG 1x1 hợp lệ để không phụ thuộc extension GD trên PHP CLI mặc định
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $fakeImage = UploadedFile::fake()->createWithContent('cover.png', $pngBytes);

        $this->actingAs($this->admin)->post('/admin/products', [
            'category_id' => $category->id,
            'course_id' => $course->id,
            'name' => 'Giáo trình CSDL',
            'sku' => 'GT-CSDL-01',
            'price' => 55000,
            'stock' => 20,
            'low_stock_threshold' => 5,
            'image' => $fakeImage,
            'is_active' => '1',
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('sku', 'GT-CSDL-01')->firstOrFail();
        $this->assertNotNull($product->image);
        $this->assertFileExists(public_path($product->image));

        // Kiểm tra sửa sản phẩm
        $this->actingAs($this->admin)->put("/admin/products/{$product->id}", [
            'category_id' => $category->id,
            'course_id' => $course->id,
            'name' => 'Giáo trình CSDL Bản 2',
            'sku' => 'GT-CSDL-01',
            'price' => 60000,
            'stock' => 4,
            'low_stock_threshold' => 5,
            'is_active' => '1',
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'price' => 60000, 'stock' => 4]);

        // Tạo đơn hàng gắn sản phẩm để kiểm tra chặn xóa
        $order = Order::create([
            'user_id' => $this->admin->id,
            'customer_name' => 'Sinh viên A',
            'customer_phone' => '0905123456',
            'delivery_method' => 'pickup',
            'subtotal' => 60000,
            'discount_amount' => 0,
            'total_amount' => 60000,
            'status' => Order::STATUS_COMPLETED,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 60000,
        ]);

        $this->actingAs($this->admin)->delete("/admin/products/{$product->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $product->id]);

        // Dọn ảnh test đã upload
        if (is_file(public_path($product->image))) {
            @unlink(public_path($product->image));
        }
    }

    public function test_coupon_crud_and_validation(): void
    {
        // Phần trăm > 100 phải báo lỗi validation
        $this->actingAs($this->admin)->post('/admin/coupons', [
            'code' => 'BAD150',
            'name' => 'Sai phần trăm',
            'discount_type' => Coupon::TYPE_PERCENT,
            'discount_value' => 150,
            'min_order_amount' => 0,
        ])->assertSessionHasErrors('discount_value');

        $this->actingAs($this->admin)->post('/admin/coupons', [
            'code' => 'sinhvien15',
            'name' => 'Giảm 15%',
            'discount_type' => Coupon::TYPE_PERCENT,
            'discount_value' => 15,
            'min_order_amount' => 50000,
            'max_uses' => 20,
            'is_active' => '1',
        ])->assertRedirect(route('admin.coupons.index'));

        $coupon = Coupon::where('code', 'SINHVIEN15')->firstOrFail();

        $this->actingAs($this->admin)->patch("/admin/coupons/{$coupon->id}/toggle")
            ->assertRedirect();
        $this->assertFalse($coupon->fresh()->is_active);

        $this->actingAs($this->admin)->delete("/admin/coupons/{$coupon->id}")
            ->assertRedirect(route('admin.coupons.index'));
        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);
    }
}
