<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DanhMuc;
use App\Models\SanPham;
use App\Models\User;
use App\Services\ProductCatalogService;
use DOMDocument;
use DOMXPath;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PDOException;
use Tests\TestCase;

class ProductIndexTest extends TestCase
{
    use RefreshDatabase;

    private const CARD_LINKS = '//ul[contains(concat(" ", normalize-space(@class), " "), " product-grid ")]/li//h2/a';

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame('sqlite', config('database.connections.sqlite.driver'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_guest_can_view_the_catalog_with_real_products(): void
    {
        $product = $this->product($this->category(), 'lap-trinh-web');

        $response = $this->get('/san-pham');

        $response->assertOk()->assertViewIs('catalog.index')
            ->assertSee('<h1 class="h2 mb-2">Danh sách sản phẩm</h1>', false)
            ->assertSee('1 sản phẩm');
        $this->assertSame([$product->id], $response->viewData('products')->getCollection()->modelKeys());
        $this->assertSame([$product->ten], $this->cardTitles($response));
    }

    public function test_active_customer_can_view_the_catalog(): void
    {
        $customer = User::factory()->create();
        $product = $this->product($this->category(), 'giao-trinh-khach-hang');

        $response = $this->actingAs($customer)->get('/san-pham');

        $response->assertOk()->assertViewIs('catalog.index');
        $this->assertSame([$product->ten], $this->cardTitles($response));
    }

    public function test_catalog_excludes_disabled_products_and_products_in_disabled_categories(): void
    {
        $category = $this->category();
        $visible = $this->product($category, 'sach-con-ban');
        $disabled = $this->product($category, 'sach-ngung-ban', ['trang_thai' => 'vo_hieu_hoa']);
        $hidden = $this->product($this->category('vo_hieu_hoa'), 'sach-trong-danh-muc-an');

        $response = $this->get('/san-pham');

        $response->assertOk()->assertDontSeeText($disabled->ten)->assertDontSeeText($hidden->ten);
        $paginator = $response->viewData('products');
        $this->assertSame(1, $paginator->total());
        $this->assertSame([$visible->id], $paginator->getCollection()->modelKeys());
        $this->assertSame([$visible->ten], $this->cardTitles($response));
    }

    public function test_cards_render_vnd_cover_alt_placeholder_stock_and_encoded_detail_url(): void
    {
        $category = $this->category();
        $covered = $this->product($category, 'giáo-trình', [
            'ten' => 'Giáo trình có bìa',
            'hinh_anh' => 'products/cover.webp',
            'so_luong_ton' => 2,
        ]);
        $uncovered = $this->product($category, 'sach-khong-bia', ['ten' => 'Giáo trình không bìa']);

        $response = $this->get('/san-pham');

        $response->assertOk();
        $html = $this->xpath($response);
        $cards = '//li[contains(concat(" ", normalize-space(@class), " "), " product-card ")]';
        $inStock = $cards.'[.//h2/a[normalize-space()="Giáo trình có bìa"]]';
        $outOfStock = $cards.'[.//h2/a[normalize-space()="Giáo trình không bìa"]]';
        $this->assertSame(2.0, $html->evaluate('count('.$cards.')'));
        $this->assertSame(url('/san-pham/gi%C3%A1o-tr%C3%ACnh'), $html->evaluate('string('.$inStock.'//h2/a/@href)'));
        $this->assertSame(url('/san-pham/'.$uncovered->slug), $html->evaluate('string('.$outOfStock.'//h2/a/@href)'));
        $this->assertSame(asset('storage/products/cover.webp'), $html->evaluate('string('.$inStock.'//img/@src)'));
        $this->assertSame('Bìa sách '.$covered->ten, $html->evaluate('string('.$inStock.'//img/@alt)'));
        $this->assertSame('125.000 ₫', $html->evaluate('normalize-space('.$inStock.'//p[contains(@class, "price")])'));
        $this->assertSame('Còn hàng', $html->evaluate('normalize-space('.$inStock.'//span[contains(@class, "badge")])'));
        $this->assertSame('Hết hàng', $html->evaluate('normalize-space('.$outOfStock.'//span[contains(@class, "badge")])'));
        $this->assertSame('Chưa có ảnh bìa', $html->evaluate('normalize-space('.$outOfStock.'//div[@class="product-placeholder"])'));
        $this->assertSame(0.0, $html->evaluate('count('.$outOfStock.'//img)'));
    }

    public function test_unrated_product_has_no_fake_score(): void
    {
        $product = $this->product($this->category(), 'sach-chua-danh-gia');

        $response = $this->get('/san-pham');

        $response->assertOk()->assertSeeText('Chưa có đánh giá');
        $row = $response->viewData('products')->getCollection()->sole();
        $this->assertSame($product->id, $row->id);
        $this->assertSame(0, (int) $row->danh_gias_count);
        $this->assertNull($row->danh_gias_avg_so_sao);
        $this->assertStringNotContainsString('/5', $this->xpath($response)->evaluate('string(//li[@class="card product-card"])'));
    }

    public function test_catalog_displays_exact_single_and_multiple_review_aggregates(): void
    {
        $category = $this->category();
        $single = $this->product($category, 'mot-danh-gia');
        $multiple = $this->product($category, 'nhieu-danh-gia');
        $this->review($single, 4);
        foreach ([5, 4, 4] as $score) {
            $this->review($multiple, $score);
        }

        $response = $this->get('/san-pham');

        $response->assertOk();
        $rows = $response->viewData('products')->getCollection()->keyBy('id');
        $this->assertSame(1, (int) $rows[$single->id]->danh_gias_count);
        $this->assertSame(4.0, (float) $rows[$single->id]->danh_gias_avg_so_sao);
        $this->assertSame(3, (int) $rows[$multiple->id]->danh_gias_count);
        $this->assertEqualsWithDelta(13 / 3, (float) $rows[$multiple->id]->danh_gias_avg_so_sao, 0.000001);
        $html = $this->xpath($response);
        $this->assertSame('4,0/5 (1 lượt đánh giá)', $html->evaluate('normalize-space(//li[.//h2/a[normalize-space()="mot-danh-gia"]]/div/p[last()])'));
        $this->assertSame('4,3/5 (3 lượt đánh giá)', $html->evaluate('normalize-space(//li[.//h2/a[normalize-space()="nhieu-danh-gia"]]/div/p[last()])'));
    }

    public function test_catalog_paginates_25_eligible_products_across_three_pages(): void
    {
        $category = $this->category();
        $eligible = [];
        $publishedAt = now()->subDay();
        for ($index = 1; $index <= 25; $index++) {
            $eligible[] = $this->product($category, 'sach-phan-trang-'.$index, [
                'created_at' => $publishedAt->copy()->addMinutes($index),
            ]);
        }
        $excluded = $this->product($category, 'sach-khong-phan-trang', ['trang_thai' => 'vo_hieu_hoa']);
        $expectedPages = array_chunk(array_reverse($eligible), 12);

        foreach ($expectedPages as $index => $expected) {
            $page = $index + 1;
            $response = $this->get('/san-pham?page='.$page);

            $response->assertOk()->assertSee('25 sản phẩm')->assertDontSeeText($excluded->ten);
            $paginator = $response->viewData('products');
            $this->assertSame(25, $paginator->total());
            $this->assertSame(12, $paginator->perPage());
            $this->assertSame($page, $paginator->currentPage());
            $this->assertSame(3, $paginator->lastPage());
            $this->assertSame(array_column($expected, 'id'), $paginator->getCollection()->modelKeys());
            $this->assertSame(array_column($expected, 'ten'), $this->cardTitles($response));
            $linkedPage = $page < 3 ? $page + 1 : 2;
            $this->assertContains(url('/san-pham').'?page='.$linkedPage, $this->paginationLinks($response));
        }
    }

    public function test_catalog_orders_by_creation_time_before_descending_id(): void
    {
        $category = $this->category();
        $recent = now()->startOfSecond();
        $first = $this->product($category, 'cung-gio-a', ['created_at' => $recent]);
        $second = $this->product($category, 'cung-gio-b', ['created_at' => $recent]);
        $older = $this->product($category, 'cu-hon', ['created_at' => $recent->copy()->subDay()]);

        [$response, $queries] = $this->catalogRequestWithQueries();

        $response->assertOk();
        $this->assertSame([$second->ten, $first->ten, $older->ten], $this->cardTitles($response));
        $this->assertSame([$second->id, $first->id, $older->id], $response->viewData('products')->getCollection()->modelKeys());
        // SQLite may return matching IDs in reverse index order even without an explicit tie-breaker.
        $this->assertMatchesRegularExpression('/\border by created_at desc, id desc\b/i', implode("\n", $queries));
    }

    public function test_catalog_with_no_products_renders_empty_state_and_home_link(): void
    {
        $response = $this->get('/san-pham');

        $response->assertOk()->assertSeeText('Chưa có sản phẩm')->assertSeeText('0 sản phẩm');
        $this->assertSame(0, $response->viewData('products')->total());
        $this->assertSame([], $this->cardTitles($response));
        $this->assertSame(url('/'), $this->xpath($response)->evaluate('string(//main//a[normalize-space()="Về trang chủ"]/@href)'));
    }

    public function test_catalog_with_only_ineligible_products_renders_empty_state(): void
    {
        $disabled = $this->product($this->category(), 'sach-bi-an', ['trang_thai' => 'vo_hieu_hoa']);
        $hidden = $this->product($this->category('vo_hieu_hoa'), 'sach-danh-muc-an');

        $response = $this->get('/san-pham');

        $response->assertOk()->assertSeeText('Chưa có sản phẩm')
            ->assertDontSeeText($disabled->ten)->assertDontSeeText($hidden->ten);
        $this->assertSame(0, $response->viewData('products')->total());
        $this->assertSame([], $this->cardTitles($response));
    }

    public function test_catalog_escapes_product_name_in_text_and_image_alt(): void
    {
        $name = '<script type="text/plain">Tên sách thử</script>';
        $this->product($this->category(), 'sach-thu-xss', [
            'ten' => $name,
            'hinh_anh' => 'products/cover.webp',
        ]);

        $response = $this->get('/san-pham');

        $response->assertOk()->assertSee($name)->assertDontSee($name, false);
        $this->assertSame([$name], $this->cardTitles($response));
        $html = $this->xpath($response);
        $this->assertSame('Bìa sách '.$name, $html->evaluate('string(//ul[contains(@class, "product-grid")]//img/@alt)'));
        $this->assertSame(0.0, $html->evaluate('count(//ul[contains(@class, "product-grid")]//script)'));
    }

    public function test_catalog_query_count_does_not_grow_with_product_cards(): void
    {
        $category = $this->category();
        $this->review($this->product($category, 'sach-dau'), 5);

        [$small, $smallQueries] = $this->catalogRequestWithQueries();

        for ($index = 1; $index < 12; $index++) {
            $this->product($category, 'sach-them-'.$index);
        }

        [$large, $largeQueries] = $this->catalogRequestWithQueries();

        $small->assertOk();
        $large->assertOk();
        $this->assertCount(1, $this->cardTitles($small));
        $this->assertCount(12, $this->cardTitles($large));
        $this->assertCount(4, $smallQueries);
        $this->assertCount(count($smallQueries), $largeQueries);
        $aggregateQueries = array_values(array_filter($largeQueries, fn (string $query): bool => str_contains($query, 'avg(')));
        $this->assertCount(1, $aggregateQueries);
        $this->assertMatchesRegularExpression(
            '/avg\((?:danh_gia\.)?so_sao\).*from danh_gia.*count\(\*\).*from danh_gia.*from san_pham/s',
            $aggregateQueries[0]
        );
    }

    public function test_home_catalog_link_opens_the_product_index(): void
    {
        $home = $this->get('/');
        $catalogLink = $this->xpath($home)->evaluate('string(//main//a[normalize-space()="Xem tất cả sản phẩm"]/@href)');

        $home->assertOk();
        $this->assertSame(url('/san-pham'), $catalogLink);
        $this->get($catalogLink)->assertOk()->assertViewIs('catalog.index');
    }

    public function test_catalog_hides_database_failure_details_when_debug_is_disabled(): void
    {
        config(['app.debug' => false]);
        $sql = 'select confidential_column from confidential_table';
        $detail = 'fixture-private-database-details';
        $this->mock(ProductCatalogService::class)
            ->shouldReceive('paginate')->once()
            ->andThrow(new QueryException('sqlite', $sql, [], new PDOException($detail)));

        $response = $this->get('/san-pham');

        $response->assertStatus(500)->assertSeeText('Lỗi hệ thống')
            ->assertDontSee($sql)->assertDontSee($detail)
            ->assertDontSee('confidential_table')->assertDontSee('Stack trace')
            ->assertDontSee('QueryException');
    }

    public function test_oldest_first_is_stable_across_filtered_pages(): void
    {
        $category = $this->category();
        $time = now();
        $ids = [];
        for ($i = 0; $i < 13; $i++) {
            $ids[] = $this->product($category, 'book-'.$i, ['created_at' => $time])->id;
        }
        $first = $this->get('/san-pham?sort=old&gia_min=0')->assertOk()->viewData('products');
        $this->assertSame(array_slice($ids, 0, 12), $first->getCollection()->modelKeys());
        $this->assertStringContainsString('gia_min=0&sort=old&page=2', $first->nextPageUrl());
        $this->assertSame([$ids[12]], $this->get($first->nextPageUrl())->viewData('products')->getCollection()->modelKeys());
        foreach (['sort=old%00', 'sort[]=old', 'sort=id+desc', 'page=-1', 'page=0', 'page[]=1', 'page=9999999999999999999'] as $query) {
            $this->get('/san-pham?'.$query)->assertStatus(422)->assertSee('catalog-'.substr($query, 0, 4).'-error');
        }
    }

    public function test_related_cards_use_one_query_and_live_review_aggregates(): void
    {
        $service = app(\App\Contracts\SanPhamServiceInterface::class);
        $category = $this->category();
        $main = $this->product($category, 'main');
        $hidden = $this->product($this->category('vo_hieu_hoa'), 'hidden');
        $this->product($category, 'disabled', ['trang_thai' => 'vo_hieu_hoa']);
        $empty = $this->product($category, 'empty');
        $stock = $this->product($category, 'stock', ['so_luong_ton' => 1]);
        $this->review($stock, 3);
        $this->review($stock, 5);
        $this->assertTrue($service->laySanPhamLienQuan($hidden)->isEmpty());
        DB::enableQueryLog();
        $cards = $service->laySanPhamLienQuan($main);
        $this->assertSame([$stock->id, $empty->id], $cards->modelKeys());
        $this->assertSame(4.0, (float) $cards[0]->danh_gias_avg_so_sao);
        $this->assertSame(2, $cards[0]->danh_gias_count);
        $this->assertNull($cards[1]->danh_gias_avg_so_sao);
        $this->assertCount(1, DB::getQueryLog());
        DB::disableQueryLog();
        DB::table('danh_gia')->where('san_pham_id', $stock->id)->where('so_sao', 3)->update(['so_sao' => 1]);
        $this->assertSame(3.0, (float) $service->laySanPhamLienQuan($main, 1)->sole()->danh_gias_avg_so_sao);
        foreach (range(1, 4) as $i) {
            $this->product($category, 'extra-'.$i);
        }
        $this->assertCount(4, $service->laySanPhamLienQuan($main, 10));
    }

    public function test_api_search_pagination_detail_and_public_scope(): void
    {
        $category = $this->category();
        $course = \App\Models\HocPhan::create(['ten' => 'Web', 'ma_hoc_phan' => 'HP01']);
        $hidden = $this->product($this->category('vo_hieu_hoa'), 'hidden');
        $disabled = $this->product($category, 'disabled', ['trang_thai' => 'vo_hieu_hoa']);
        foreach (range(1, 13) as $i) {
            $book = $this->product($category, 'book-'.$i, ['ten' => 'Đồ họa '.$i]);
            $book->hocPhans()->attach($course);
        }
        $this->review($book, 4);
        $base = '/api/v1/san-pham';
        $this->getJson($base)->assertJsonPath('meta.total', 13);
        $this->getJson($base.'?q='.rawurlencode('📚'))->assertOk()->assertJsonCount(0, 'data');
        $first = $this->getJson($base.'?q=DO+HOA&hoc_phan=hp01&sort=old&gia_min=0&extra=secret')
            ->assertOk()->assertJsonPath('success', true)->assertJsonCount(12, 'data')
            ->assertJsonPath('data.0.rating', null)->assertJsonPath('data.0.count', 0)
            ->assertJsonPath('meta.per_page', 12)->assertDontSee('secret');
        $this->assertStringContainsString('hoc_phan=HP01', $first->json('links.next'));
        $this->getJson($first->json('links.next'))->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $book->id)->assertJsonPath('data.0.rating', 4);
        $this->getJson($base.'/'.$book->id)->assertOk()->assertJsonPath('data.hoc_phan.0.ma_hoc_phan', 'HP01')
            ->assertJsonCount(4, 'data.lien_quan')->assertJsonPath('data.con_hang', false)
            ->assertDontSee('so_luong_ton')->assertDontSee('trang_thai')->assertDontSee('pivot')->assertDontSee('user_id');
        foreach ([$hidden->id, $disabled->id, '999999', 'abc'] as $id) {
            $this->get($base.'/'.$id)->assertNotFound()->assertJsonPath('error', 'NOT_FOUND');
        }
        $this->get($base.'?q[]=1&sort=id+desc&page=0&gia_min=%00&hoc_phan=%FF')
            ->assertStatus(422)->assertJsonPath('error', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors(['q', 'sort', 'page', 'gia_min', 'hoc_phan'])->assertDontSee('trace');
    }

    public function test_api_read_limit_is_shared_by_list_and_detail(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->getJson('/api/v1/san-pham?page=0')->assertStatus(422);
        }
        $this->getJson('/api/v1/san-pham/1')->assertStatus(429)->assertHeader('Retry-After')
            ->assertJsonPath('error', 'TOO_MANY_REQUESTS');
    }

    private function category(string $status = 'hoat_dong'): DanhMuc
    {
        return DanhMuc::create(['ten' => 'Danh mục '.$status, 'slug' => $status, 'trang_thai' => $status]);
    }

    private function product(DanhMuc $category, string $slug, array $attributes = []): SanPham
    {
        $product = $category->sanPhams()->make(['ma_san_pham' => $slug, 'slug' => $slug, 'ten' => $slug, 'gia_ban' => 125000]);
        $product->forceFill($attributes)->save();

        return $product;
    }

    private function review(SanPham $product, int $score): void
    {
        $user = User::factory()->create();
        $orderId = DB::table('don_hang')->insertGetId([
            'user_id' => $user->id,
            'ma_don_hang' => 'PG02-'.$user->id,
            'idempotency_key' => (string) Str::uuid(),
            'request_hash' => hash('sha256', 'pg02-review-'.$user->id),
            'ten_nguoi_nhan' => $user->name,
            'so_dien_thoai_nhan' => '0900000000',
            'hinh_thuc_nhan_hang' => 'nhan_tai_cua_hang',
            'dia_chi_nhan_snapshot' => 'Nhận tại cửa hàng',
            'tong_tien_hang' => $product->gia_ban,
            'tong_thanh_toan' => $product->gia_ban,
            'trang_thai' => 'hoan_tat',
            'phuong_thuc_thanh_toan' => 'cod',
            'trang_thai_thanh_toan' => 'da_thanh_toan',
            'da_thanh_toan_at' => now(),
            'hoan_tat_at' => now(),
        ]);
        $detailId = DB::table('chi_tiet_don')->insertGetId([
            'don_hang_id' => $orderId,
            'san_pham_id' => $product->id,
            'ten_san_pham_snapshot' => $product->ten,
            'don_gia' => $product->gia_ban,
            'so_luong' => 1,
            'thanh_tien' => $product->gia_ban,
        ]);
        DB::table('danh_gia')->insert([
            'user_id' => $user->id,
            'san_pham_id' => $product->id,
            'chi_tiet_don_id' => $detailId,
            'so_sao' => $score,
        ]);
    }

    private function xpath(TestResponse $response): DOMXPath
    {
        $document = new DOMDocument();
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);

        return new DOMXPath($document);
    }

    private function cardTitles(TestResponse $response): array
    {
        $links = $this->xpath($response)->query(self::CARD_LINKS);

        return array_map(fn ($link): string => trim($link->textContent), iterator_to_array($links));
    }

    private function paginationLinks(TestResponse $response): array
    {
        $links = $this->xpath($response)->query('//ul[contains(concat(" ", normalize-space(@class), " "), " pagination ")]//a/@href');

        return array_map(fn ($link): string => $link->nodeValue, iterator_to_array($links));
    }

    private function catalogRequestWithQueries(): array
    {
        DB::enableQueryLog();
        try {
            $response = $this->get('/san-pham');
            $queries = array_column(DB::getQueryLog(), 'query');
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $queries = array_map(fn (string $query): string => str_replace('"', '', strtolower($query)), $queries);
        $catalog = array_values(array_filter(
            $queries,
            fn (string $query): bool => preg_match('/\b(?:from|join) (?:san_pham|danh_muc|danh_gia|hoc_phan)\b/', $query) === 1
        ));

        return [$response, $catalog];
    }
}
