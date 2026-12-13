<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DanhMuc;
use App\Models\SanPham;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_eligible_catalog_records_and_links_for_guests(): void
    {
        $category = DanhMuc::create(['ten' => 'Giáo trình cơ sở', 'slug' => 'giao-trinh-co-so']);
        $hidden = DanhMuc::create([
            'ten' => 'Danh mục bị ẩn',
            'slug' => 'danh-muc-bi-an',
            'trang_thai' => 'vo_hieu_hoa',
        ]);
        $older = $this->createProduct($category, 'co-so', 'Cơ sở dữ liệu', [
            'created_at' => now()->subDay(),
        ]);
        $newest = $this->createProduct($category, 'lap-trinh', 'Lập trình Web', [
            'hinh_anh' => 'products/lap-trinh.webp',
            'so_luong_ton' => 3,
        ]);
        $this->createProduct($category, 'da-an', 'Sách bị ẩn', ['trang_thai' => 'vo_hieu_hoa']);
        $this->createProduct($hidden, 'khong-con-cong-khai', 'Sách trong danh mục ẩn');

        $this->get('/')
            ->assertOk()
            ->assertSee('Khám phá sách và giáo trình')
            ->assertSee('Giáo trình cơ sở')
            ->assertSee('href="'.url('/san-pham').'"', false)
            ->assertSee('href="'.url('/san-pham').'?danh_muc='.$category->id.'"', false)
            ->assertSee('href="'.url('/san-pham/'.$newest->slug).'"', false)
            ->assertSee('href="'.url('/san-pham/'.$older->slug).'"', false)
            ->assertSeeTextInOrder(['Lập trình Web', 'Cơ sở dữ liệu'])
            ->assertSee('125.000 ₫')
            ->assertSee('Còn hàng')
            ->assertSee('Hết hàng')
            ->assertSee('src="'.asset('storage/products/lap-trinh.webp').'"', false)
            ->assertSee('Chưa có ảnh bìa')
            ->assertDontSee('Danh mục bị ẩn')
            ->assertDontSee('Sách bị ẩn')
            ->assertDontSee('Sách trong danh mục ẩn');
    }

    public function test_home_orders_products_by_creation_time_then_id_descending(): void
    {
        $category = DanhMuc::create(['ten' => 'Sách tham khảo', 'slug' => 'tham-khao']);
        $recent = now()->startOfSecond();
        $firstTied = $this->createProduct($category, 'cung-ngay-a', 'Sách cùng ngày A', [
            'created_at' => $recent,
        ]);
        $secondTied = $this->createProduct($category, 'cung-ngay-b', 'Sách cùng ngày B', [
            'created_at' => $recent,
        ]);
        $older = $this->createProduct($category, 'cu-hon', 'Sách cũ hơn', [
            'created_at' => $recent->copy()->subDay(),
        ]);

        DB::enableQueryLog();
        try {
            $response = $this->get('/');
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $response->assertOk()->assertSeeTextInOrder([$secondTied->ten, $firstTied->ten, $older->ten]);
        $this->assertSame(
            [$secondTied->id, $firstTied->id, $older->id],
            $response->viewData('products')->modelKeys()
        );
        // A reverse index scan can return tied rows by descending ID even without an explicit tie-breaker.
        $this->assertMatchesRegularExpression(
            '/\bfrom ["`]san_pham["`][^\r\n]*\border by ["`]created_at["`] desc, ["`]id["`] desc\b/i',
            implode("\n", array_column($queries, 'query'))
        );
    }

    public function test_home_passes_and_renders_exactly_eight_products(): void
    {
        $category = DanhMuc::create(['ten' => 'Sách tham khảo', 'slug' => 'tham-khao']);
        $publishedAt = now()->subDay();
        $products = [];
        for ($index = 1; $index <= 10; $index++) {
            $products[] = $this->createProduct($category, 'sach-'.$index, sprintf('Tựa sách số %02d', $index), [
                'created_at' => $publishedAt->copy()->addMinutes($index),
            ]);
        }

        $response = $this->get('/');

        $response->assertOk();
        $this->assertCount(8, $response->viewData('products'));

        $document = new DOMDocument();
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $this->assertSame(8.0, $xpath->evaluate('count(//section[@aria-labelledby="home-products"]/ul/li)'));

        foreach (array_slice($products, 2) as $product) {
            $response->assertSeeText($product->ten);
        }
        foreach (array_slice($products, 0, 2) as $excluded) {
            $response->assertDontSeeText($excluded->ten)
                ->assertDontSee('href="'.url('/san-pham/'.$excluded->slug).'"', false);
        }
    }

    public function test_home_escapes_category_and_product_names(): void
    {
        $categoryName = '<strong>Danh mục thử</strong>';
        $productName = '<script type="text/plain">Tên sách thử</script>';
        $category = DanhMuc::create(['ten' => $categoryName, 'slug' => 'danh-muc-thu']);
        $this->createProduct($category, 'sach-thu', $productName);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee($categoryName)
            ->assertSee($productName)
            ->assertDontSee($categoryName, false)
            ->assertDontSee($productName, false);
    }

    public function test_home_shows_active_categories_when_no_products_are_eligible(): void
    {
        $category = DanhMuc::create(['ten' => 'Giáo trình cơ sở', 'slug' => 'giao-trinh-co-so']);
        $product = $this->createProduct($category, 'sach-da-an', 'Sách đã ẩn', [
            'trang_thai' => 'vo_hieu_hoa',
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Giáo trình cơ sở')
            ->assertDontSee('Chưa có danh mục')
            ->assertSee('Chưa có sản phẩm')
            ->assertDontSee($product->ten);
    }

    public function test_customer_can_access_home_and_see_empty_states(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Tài khoản')
            ->assertSee('Chưa có danh mục')
            ->assertSee('Chưa có sản phẩm')
            ->assertSee('href="'.url('/san-pham').'"', false);
    }

    private function createProduct(DanhMuc $category, string $slug, string $name, array $attributes = []): SanPham
    {
        $product = $category->sanPhams()->make([
            'ma_san_pham' => $slug,
            'slug' => $slug,
            'ten' => $name,
            'gia_ban' => 125000,
        ]);
        $product->forceFill($attributes)->save();

        return $product;
    }
}
