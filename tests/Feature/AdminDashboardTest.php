<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_revenue_best_sellers_and_low_stock_alerts(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $student = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $category = Category::create(['name' => 'Văn phòng phẩm', 'slug' => 'van-phong-pham']);

        $pen = Product::create([
            'category_id' => $category->id,
            'name' => 'Bút bi Thiên Long',
            'slug' => 'but-bi-thien-long',
            'price' => 10000,
            'stock' => 3, // <= ngưỡng 10 -> cảnh báo
            'low_stock_threshold' => 10,
        ]);

        $notebook = Product::create([
            'category_id' => $category->id,
            'name' => 'Vở Campus 200 trang',
            'slug' => 'vo-campus-200-trang',
            'price' => 20000,
            'stock' => 50,
            'low_stock_threshold' => 10,
        ]);

        $completedOrder = Order::create([
            'user_id' => $student->id,
            'customer_name' => $student->name,
            'customer_phone' => '0905123456',
            'delivery_method' => 'dormitory',
            'delivery_address' => 'KTX A-101',
            'subtotal' => 70000,
            'discount_amount' => 0,
            'total_amount' => 70000,
            'status' => Order::STATUS_COMPLETED,
        ]);

        OrderItem::create([
            'order_id' => $completedOrder->id,
            'product_id' => $pen->id,
            'quantity' => 5,
            'unit_price' => 10000,
        ]);
        OrderItem::create([
            'order_id' => $completedOrder->id,
            'product_id' => $notebook->id,
            'quantity' => 1,
            'unit_price' => 20000,
        ]);

        // Đơn đã hủy không được tính vào doanh thu
        $cancelledOrder = Order::create([
            'user_id' => $student->id,
            'customer_name' => $student->name,
            'customer_phone' => '0905123456',
            'delivery_method' => 'pickup',
            'subtotal' => 900000,
            'discount_amount' => 0,
            'total_amount' => 900000,
            'status' => Order::STATUS_CANCELLED,
        ]);
        OrderItem::create([
            'order_id' => $cancelledOrder->id,
            'product_id' => $notebook->id,
            'quantity' => 45,
            'unit_price' => 20000,
        ]);

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk();
        $response->assertViewHas('summary', function (array $summary) {
            return $summary['completed_revenue'] === 70000
                && $summary['completed_orders'] === 1
                && $summary['low_stock_count'] === 1;
        });
        $response->assertViewHas('bestSellingProducts', function ($bestSellers) use ($pen, $notebook) {
            return $bestSellers->count() === 2
                && (int) $bestSellers->first()->id === $pen->id
                && (int) $bestSellers->first()->total_sold === 5
                && (int) $bestSellers->last()->id === $notebook->id
                && (int) $bestSellers->last()->total_sold === 1;
        });
        $response->assertSee('70.000 đ');
        $response->assertSee('Bút bi Thiên Long');
    }
}
