<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DanhMuc;
use App\Models\SanPham;
use App\Models\User;
use App\Services\ProductCatalogService;
use DOMDocument;
use DOMXPath;
use Illuminate\Database\Connection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    #[DataProvider('publicSearches')]
    public function test_guest_and_customer_can_search_with_normalized_input(bool $customer, string $input, string $expected): void
    {
        if ($customer) {
            $this->actingAs(new User(['name' => 'Khách kiểm thử LU08']));
        }
        $this->mockSearch($expected, [$this->card('Giáo trình kiểm thử')]);

        $response = $this->get($this->searchUrl($input));

        $response->assertOk()->assertViewIs('catalog.index')->assertViewHas('searchQuery', $expected)
            ->assertSeeText('Kết quả tìm kiếm cho “'.$expected.'”')
            ->assertSeeText('Giáo trình kiểm thử');
        $this->assertSame($expected, $this->xpath($response)->evaluate('string(//input[@id="header-search"]/@value)'));
    }

    public static function publicSearches(): array
    {
        return [
            'guest and Unicode whitespace' => [false, "\u{00A0}Giáo\u{2003}\ttrình\u{3000}", 'Giáo trình'],
            'customer' => [true, 'Lập trình', 'Lập trình'],
            '100 code points after normalization' => [false, "\u{00A0}".str_repeat('ế', 98)."\u{2003}\tA ", str_repeat('ế', 98).' A'],
            '100 code points including combining marks' => [false, str_repeat("e\u{0302}", 50), str_repeat("e\u{0302}", 50)],
            'FX06 CGJ followed by 99 letters' => [false, "\u{034F}".str_repeat('a', 99), "\u{034F}".str_repeat('a', 99)],
            'FX07 99 letters followed by CGJ' => [false, str_repeat('a', 99)."\u{034F}", str_repeat('a', 99)."\u{034F}"],
            'FX08 100 ASCII letters' => [false, str_repeat('a', 100), str_repeat('a', 100)],
        ];
    }

    #[DataProvider('emptySearches')]
    public function test_missing_or_empty_search_uses_the_default_catalog(string $url): void
    {
        $this->mockSearch(null, [$this->card('Sản phẩm mặc định')]);

        $response = $this->get($url);

        $response->assertOk()->assertViewHas('searchQuery', '')
            ->assertSeeText('Sản phẩm mặc định')->assertDontSeeText('Kết quả tìm kiếm cho');
        $this->assertSame('', $this->xpath($response)->evaluate('string(//input[@id="header-search"]/@value)'));
    }

    public static function emptySearches(): array
    {
        return [
            'missing' => ['/san-pham'],
            'empty' => ['/san-pham?q='],
            'Unicode whitespace' => ['/san-pham?q='.rawurlencode("\u{00A0}\u{2003}\u{3000}\t")],
        ];
    }

    #[DataProvider('invalidSearches')]
    public function test_invalid_search_returns_accessible_html_422_without_querying_catalog(string $query, string $message): void
    {
        config(['app.debug' => false]);
        $catalog = $this->mock(ProductCatalogService::class);
        $catalog->allows('paginate')->andReturn(new LengthAwarePaginator([], 0, 12));
        $catalog->shouldReceive('filterOptions')->once()->andReturn(['catalogCategories' => [], 'catalogCourses' => []]);

        // The percent-encoded byte sequence is sent through the real HTTP request pipeline.
        $response = $this->get('/san-pham?'.$query, ['Accept' => 'text/html']);

        $response->assertStatus(422)->assertHeaderMissing('Location')->assertSeeText($message)
            ->assertDontSee('Stack trace')->assertDontSee('SQLSTATE');
        $this->assertStringStartsWith('text/html', $response->headers->get('Content-Type'));
        $xpath = $this->xpath($response);
        $this->assertSame('', $xpath->evaluate('string(//input[@id="header-search"]/@value)'));
        $this->assertSame('true', $xpath->evaluate('string(//input[@id="header-search"]/@aria-invalid)'));
        $this->assertSame('header-search-error', $xpath->evaluate('string(//input[@id="header-search"]/@aria-describedby)'));
        $this->assertSame($message, $xpath->evaluate('normalize-space(//*[@id="header-search-error"])'));
        $catalog->shouldNotHaveReceived('paginate');
    }

    public static function invalidSearches(): array
    {
        return [
            '101 code points' => ['q='.rawurlencode(str_repeat('ế', 101)), 'Từ khóa tìm kiếm không được vượt quá 100 ký tự.'],
            'combining marks count before folding' => ['q='.rawurlencode(str_repeat("e\u{0302}", 50)."\u{0301}"), 'Từ khóa tìm kiếm không được vượt quá 100 ký tự.'],
            'FX10 abc array' => ['q%5B%5D=abc', 'Từ khóa tìm kiếm phải là một chuỗi ký tự.'],
            'nested array' => ['q%5Ba%5D%5Bb%5D=web', 'Từ khóa tìm kiếm phải là một chuỗi ký tự.'],
            'invalid UTF-8' => ['q=%C3%28', 'Từ khóa tìm kiếm phải là chuỗi UTF-8 hợp lệ.'],
            'one combining mark' => ['q=%CC%81', 'Từ khóa tìm kiếm phải có nội dung sau khi bỏ dấu tổ hợp.'],
            'combining marks separated by spaces' => ['q=%CC%81%E2%80%83%CC%82', 'Từ khóa tìm kiếm phải có nội dung sau khi bỏ dấu tổ hợp.'],
            'FX01 CGJ only' => ['q=%CD%8F', 'Từ khóa tìm kiếm phải có nội dung sau khi bỏ dấu tổ hợp.'],
            'FX02 CGJ followed by 100 letters' => ['q=%CD%8F'.str_repeat('a', 100), 'Từ khóa tìm kiếm không được vượt quá 100 ký tự.'],
            'FX03 100 letters followed by CGJ' => ['q='.str_repeat('a', 100).'%CD%8F', 'Từ khóa tìm kiếm không được vượt quá 100 ký tự.'],
            'FX04 CGJ surrounded by whitespace' => ['q=%20%CD%8F%E2%80%83', 'Từ khóa tìm kiếm phải có nội dung sau khi bỏ dấu tổ hợp.'],
        ];
    }

    public function test_no_matches_returns_empty_state_and_a_clean_catalog_link(): void
    {
        $this->mockSearch('không khớp', []);

        $response = $this->get($this->searchUrl('không khớp'));

        $response->assertOk()->assertSeeText('Không tìm thấy sản phẩm phù hợp')
            ->assertSeeText('Từ khóa: không khớp')->assertSeeText('0 sản phẩm');
        $this->assertSame(url('/san-pham'), $this->xpath($response)->evaluate('string(//main//a[normalize-space()="Xóa tìm kiếm"]/@href)'));
    }

    public function test_search_keyword_is_escaped_in_header_and_results(): void
    {
        $keyword = '<b data-lu08="fixture">Sách</b>';
        $this->mockSearch($keyword, [$this->card('Sách kiểm thử')]);

        $response = $this->get($this->searchUrl($keyword));

        $response->assertOk()->assertSee($keyword)->assertDontSee($keyword, false);
        $xpath = $this->xpath($response);
        $this->assertSame($keyword, $xpath->evaluate('string(//input[@id="header-search"]/@value)'));
        $this->assertSame(0.0, $xpath->evaluate('count(//*[@data-lu08="fixture"])'));
    }

    public function test_pagination_keeps_normalized_keyword_and_new_search_form_omits_page(): void
    {
        $keyword = 'Đồ họa %_!';
        $this->mockSearch($keyword, [$this->card('Sách kiểm thử')], total: 25, page: 2);

        $response = $this->get($this->searchUrl(" Đồ\u{2003}họa  %_! ").'&page=2&ref=%20test%20');

        $response->assertOk()->assertViewHas('searchQuery', $keyword);
        $xpath = $this->xpath($response);
        $next = $xpath->evaluate('string(//main//a[@rel="next"]/@href)');
        parse_str((string) parse_url($next, PHP_URL_QUERY), $query);
        $this->assertSame(['ref' => 'test', 'q' => $keyword, 'page' => '3'], $query);
        $form = '//form[.//input[@id="header-search"]]';
        $this->assertSame('GET', $xpath->evaluate('string('.$form.'/@method)'));
        $this->assertSame(url('/san-pham'), $xpath->evaluate('string('.$form.'/@action)'));
        $this->assertSame(0.0, $xpath->evaluate('count('.$form.'//*[@name="page"])'));
    }

    #[DataProvider('homeSearchQueries')]
    public function test_home_header_keeps_default_query_middleware(string $query, string $expected): void
    {
        $this->mock(\App\Services\HomeCatalogService::class, function ($mock): void {
            $mock->shouldReceive('activeCategories')->once()->andReturn(new \Illuminate\Database\Eloquent\Collection());
            $mock->shouldReceive('newestProducts')->once()->andReturn(new \Illuminate\Database\Eloquent\Collection());
        });

        $response = $this->get('/?'.$query);

        $response->assertOk()->assertSeeText('Khám phá sách và giáo trình');
        $this->assertSame($expected, $this->xpath($response)->evaluate('string(//input[@id="header-search"]/@value)'));
    }

    public static function homeSearchQueries(): array
    {
        return [
            'nested array is not reflected' => ['q%5Ba%5D%5Bb%5D=web', ''],
            'normal Laravel trimming remains enabled' => ['q=%20%CD%8Fweb%CD%8F%20', 'web'],
        ];
    }

    public function test_real_service_keeps_sql_fixed_and_binds_escaped_search_pattern(): void
    {
        $connection = DB::connection();
        $this->assertSame('sqlite', $connection->getDriverName());
        $this->assertSame(':memory:', $connection->getDatabaseName());
        // Compile the production dialect in pretend mode, retaining only the in-memory PDO.
        $connection = new \Illuminate\Database\MySqlConnection(
            $connection->getPdo(), ':memory:', '', ['driver' => 'mysql']
        );
        config(['database.connections.catalog_sql' => ['driver' => 'catalog_sql']]);
        DB::extend('catalog_sql', fn () => $connection);
        $executions = [];
        $connection->beforeExecuting(function (string $sql, array $bindings) use (&$executions): void {
            $executions[] = [$sql, $bindings];
        });
        $service = app(ProductCatalogService::class);

        DB::usingConnection('catalog_sql', function () use ($connection, $service): void {
            $connection->pretend(fn () => $service->paginate("Đo\u{0302}\u{0300} %_! O'Reilly\\tail"));
            $connection->pretend(fn () => $service->paginate('một từ khóa khác'));
        });

        $this->assertCount(2, $executions);
        [$first, $second] = $executions;
        $this->assertSame($first[0], $second[0]);
        $this->assertStringContainsString("LIKE ? ESCAPE '!'", $first[0]);
        $this->assertStringContainsString('0x5C707B4D7D', $first[0]);
        $this->assertSame('%Do !%!_!! O\'Reilly\\tail%', $first[1][2]);
        $this->assertSame('%một từ khóa khác%', $second[1][2]);
        $this->assertStringNotContainsString("O'Reilly", $first[0]);
    }

    #[Group('mariadb-search')]
    #[DataProvider('matchingNames')]
    public function test_mariadb_matches_only_the_expected_names(string $name, string $keyword, string $negative, string $prefix = ''): void
    {
        $this->beginMariaDbFixture();
        $category = $this->category();
        $marker = $category->slug;
        $expected = $this->product($category, $prefix.$marker.' '.$name);
        $this->product($category, $marker.' '.$negative, ['mo_ta' => $marker.' '.$keyword]);

        $response = $this->get($this->searchUrl($marker.' '.$keyword));

        $response->assertOk();
        $this->assertSame([$expected->id], $response->viewData('products')->getCollection()->modelKeys());
        $this->assertSame(1, $response->viewData('products')->total());
        $response->assertSeeText($expected->ten)->assertDontSeeText($marker.' '.$negative);
    }

    public static function matchingNames(): array
    {
        return [
            'full name' => ['Giáo trình Lập trình Web', 'Giáo trình Lập trình Web', 'Giáo trình Mạng'],
            'substring' => ['Giáo trình Lập trình Web', 'Giáo trình Lập', 'Giáo trình Mạng', 'Tuyển tập '],
            'accented' => ['Giáo trình Web', 'Giáo trình', 'Tài liệu Web'],
            'unaccented' => ['Giáo trình Web', 'giao trinh', 'Tài liệu Web'],
            'case-insensitive' => ['Văn phòng phẩm', 'VAN PHONG PHAM', 'Máy tính'],
            'stored Đ query d' => ['Đồ họa máy tính', 'do hoa', 'Đại số'],
            'stored d query Đ' => ['do hoa máy tính', 'ĐỒ HỌA', 'Đại số'],
            'stored đ query D' => ['đồ họa máy tính', 'DO HOA', 'Đại số'],
            'stored D query đ' => ['DO HOA máy tính', 'đồ họa', 'Đại số'],
            'stored NFD query NFC' => ["Đo\u{0302}\u{0300} ho\u{0323}a", 'Đồ họa', 'Đại số'],
            'stored NFC query NFD' => ['Đồ họa', "Đo\u{0302}\u{0300} ho\u{0323}a", 'Đại số'],
            'literal percent' => ['100% sách', '100%', '100X sách'],
            'literal underscore' => ['A_B sách', 'A_B', 'AXB sách'],
            'literal escape' => ['A!B sách', 'A!B', 'AB sách'],
            'Unicode and wildcards' => ['Đồ %_! họa', "do\u{0300} %_!", 'Đồ abcXYZ họa'],
            'apostrophe and backslash' => ["O'Reilly\\Web", "O'Reilly\\Web", 'OReilly Web'],
        ];
    }

    #[Group('mariadb-search')]
    public function test_mariadb_excludes_inactive_rows_and_preserves_stock_and_rating_aggregates(): void
    {
        $this->beginMariaDbFixture();
        $category = $this->category();
        $name = $category->slug.' sách';
        $eligible = $this->product($category, $name.' còn hiển thị');
        $disabled = $this->product($category, $name.' đã ẩn', ['trang_thai' => 'vo_hieu_hoa']);
        $hidden = $this->product($this->category('vo_hieu_hoa'), $name.' danh mục ẩn');
        $this->review($eligible, 3);
        $this->review($eligible, 4);

        $response = $this->get($this->searchUrl($name));

        $response->assertOk()->assertSeeText('Hết hàng')
            ->assertDontSeeText($disabled->ten)->assertDontSeeText($hidden->ten);
        $paginator = $response->viewData('products');
        $this->assertSame(1, $paginator->total());
        $row = $paginator->getCollection()->sole();
        $this->assertSame($eligible->id, $row->id);
        $this->assertSame(0, $row->so_luong_ton);
        $this->assertSame(2, (int) $row->danh_gias_count);
        $this->assertSame(3.5, (float) $row->danh_gias_avg_so_sao);
        $this->assertMatchesRegularExpression('/3,5\/5\s+\(2 lượt đánh giá\)/u', strip_tags($response->getContent()));
    }

    #[Group('mariadb-search')]
    public function test_mariadb_keeps_query_and_stable_order_across_pages_without_n_plus_one(): void
    {
        $connection = $this->beginMariaDbFixture();
        $category = $this->category();
        $keyword = $category->slug.' Đồ %_!';
        $recent = now()->startOfSecond();
        $first = $this->product($category, $keyword.' 01', ['created_at' => $recent]);
        $this->review($first, 5);
        [$small, $smallSql] = $this->queriesForSearch($connection, $this->searchUrl($keyword));
        $tied = [];
        for ($index = 2; $index <= 13; $index++) {
            $tied[] = $this->product($category, $keyword.' '.$index, ['created_at' => $recent]);
        }
        $older = $this->product($category, $keyword.' cũ', ['created_at' => $recent->copy()->subDay()]);
        $expected = array_merge(array_reverse(array_column($tied, 'id')), [$first->id, $older->id]);

        [$pageOne, $largeSql] = $this->queriesForSearch($connection, $this->searchUrl(str_replace(' ', '  ', $keyword)));
        $next = $this->xpath($pageOne)->evaluate('string(//main//a[@rel="next"]/@href)');
        $this->assertNotSame('', $next);
        $pageTwo = $this->get($next);

        $small->assertOk();
        $pageOne->assertOk();
        $pageTwo->assertOk();
        $this->assertSame(14, $pageOne->viewData('products')->total());
        $this->assertSame(12, $pageOne->viewData('products')->perPage());
        $this->assertSame(array_slice($expected, 0, 12), $pageOne->viewData('products')->getCollection()->modelKeys());
        $this->assertSame(array_slice($expected, 12), $pageTwo->viewData('products')->getCollection()->modelKeys());
        $this->assertSame(14, $pageTwo->viewData('products')->total());
        parse_str((string) parse_url($next, PHP_URL_QUERY), $query);
        $this->assertSame(['q' => $keyword, 'page' => '2'], $query);
        $this->assertCount(4, $smallSql);
        $this->assertCount(count($smallSql), $largeSql);
        $this->assertMatchesRegularExpression('/avg\(.*count\(\*\).*order by `created_at` desc, `id` desc/s', implode("\n", $largeSql));
    }

    #[Group('mariadb-filter')]
    public function test_combined_filters_recover_after_validation_on_mariadb(): void
    {
        $this->beginMariaDbFixture();
        $category = $this->category();
        $course = \App\Models\HocPhan::create(['ten' => 'Web', 'ma_hoc_phan' => strtoupper($category->slug)]);
        $match = $this->product($category, 'Đồ họa');
        $match->hocPhans()->attach($course);
        $this->product($category, 'Đồ họa');
        $this->product($category, 'Khác')->hocPhans()->attach($course);
        $query = ['q' => 'DO HOA', 'danh_muc' => $category->id, 'hoc_phan' => $category->slug, 'gia_min' => 125000];
        $this->get(route('catalog.index', $query + ['gia_max' => 1]))->assertStatus(422)
            ->assertSee('value="DO HOA"', false)->assertSee('value="'.$course->ma_hoc_phan.'" selected', false);
        $page = $this->get(route('catalog.index', $query + ['gia_max' => 125000]))->assertOk();
        $this->assertSame([$match->id], $page->viewData('products')->getCollection()->modelKeys());
    }

    #[Group('mariadb-filter')]
    public function test_mariadb_api_sort_and_canonical_pagination(): void
    {
        $this->beginMariaDbFixture();
        $category = $this->category();
        $course = \App\Models\HocPhan::create(['ten' => 'Web', 'ma_hoc_phan' => strtoupper($category->slug)]);
        $time = now();
        foreach (range(1, 13) as $i) {
            $book = $this->product($category, 'Đồ họa '.$i, ['created_at' => $time]);
            $book->hocPhans()->attach($course);
        }
        $first = $this->getJson('/api/v1/san-pham?q=do+hoa&sort=old&gia_min=0&danh_muc='.$category->id.'&hoc_phan='.$category->slug)
            ->assertOk()->assertJsonCount(12, 'data');
        $this->assertStringContainsString('hoc_phan='.$course->ma_hoc_phan, $first->json('links.next'));
        $this->getJson($first->json('links.next'))->assertOk()->assertJsonPath('data.0.id', $book->id);
        $this->getJson('/api/v1/san-pham/'.$book->id)->assertOk()->assertJsonCount(4, 'data.lien_quan');
    }

    private function mockSearch(?string $keyword, array $items, ?int $total = null, int $page = 1): void
    {
        $paginator = new LengthAwarePaginator($items, $total ?? count($items), 12, $page, ['path' => url('/san-pham')]);
        $catalog = $this->mock(ProductCatalogService::class);
        $catalog->shouldReceive('paginate')->once()->with($keyword)->andReturn($paginator);
        $catalog->shouldReceive('filterOptions')->once()->andReturn(['catalogCategories' => [], 'catalogCourses' => []]);
    }

    private function card(string $name): SanPham
    {
        return new SanPham(['ten' => $name, 'slug' => 'sach-kiem-thu', 'gia_ban' => 100000]);
    }

    private function searchUrl(string $keyword): string
    {
        return '/san-pham?q='.rawurlencode($keyword);
    }

    private function xpath(TestResponse $response): DOMXPath
    {
        $document = new DOMDocument();
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);

        return new DOMXPath($document);
    }

    private function beginMariaDbFixture(): Connection
    {
        if (getenv('LU08_MARIADB_TEST') !== '1' || ! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Requires an approved, dedicated MariaDB test database.');
        }

        $this->assertTrue(app()->environment('testing'));
        $connection = DB::connection();
        $this->assertSame('ltw01_bookstore_test', $connection->getDatabaseName());
        $server = $connection->selectOne('SELECT DATABASE() AS database_name, VERSION() AS server_version', [], false);
        $this->assertSame('ltw01_bookstore_test', $server->database_name);
        $this->assertStringContainsStringIgnoringCase('MariaDB', $server->server_version);
        $connection->beginTransaction();
        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());

        return $connection;
    }

    private function category(string $status = 'hoat_dong'): DanhMuc
    {
        $token = 'lu08-'.Str::lower(Str::random(12));

        return DanhMuc::create(['ten' => $token, 'slug' => $token, 'trang_thai' => $status]);
    }

    private function product(DanhMuc $category, string $name, array $attributes = []): SanPham
    {
        $token = 'lu08-'.Str::lower(Str::random(16));
        $product = $category->sanPhams()->make(['ma_san_pham' => $token, 'slug' => $token, 'ten' => $name, 'gia_ban' => 125000]);
        $product->forceFill($attributes)->save();

        return $product;
    }

    private function review(SanPham $product, int $score): void
    {
        $user = User::factory()->create();
        $orderId = DB::table('don_hang')->insertGetId([
            'user_id' => $user->id,
            'ma_don_hang' => 'LU08-'.Str::random(16),
            'idempotency_key' => (string) Str::uuid(),
            'request_hash' => hash('sha256', 'lu08-review-'.$user->id),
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

    private function queriesForSearch(Connection $connection, string $url): array
    {
        $connection->enableQueryLog();
        try {
            $response = $this->get($url);
            $queries = array_column($connection->getQueryLog(), 'query');
        } finally {
            $connection->disableQueryLog();
            $connection->flushQueryLog();
        }

        return [$response, array_filter($queries, fn (string $sql): bool => preg_match('/\b(?:from|join) `?(?:san_pham|danh_muc|danh_gia|hoc_phan)`?\b/i', $sql) === 1)];
    }
}
