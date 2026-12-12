<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DanhMuc;
use App\Models\HocPhan;
use App\Models\SanPham;
use App\Services\ProductCatalogService;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_filters_intersect_and_include_both_price_boundaries(): void
    {
        $category = DanhMuc::create(['ten' => 'Giáo trình', 'slug' => 'giao-trinh']);
        $other = DanhMuc::create(['ten' => 'Khác', 'slug' => 'khac']);
        $course = HocPhan::create(['ten' => 'Lập trình', 'ma_hoc_phan' => 'HP001']);
        $states = [
            'lower' => [$category, 50_000, true],
            'upper' => [$category, 80_000, true],
            'unlinked' => [$category, 60_000, false],
            'outside' => [$category, 80_001, true],
            'other' => [$other, 60_000, true],
        ];
        $products = [];
        foreach ($states as $slug => [$owner, $price, $linked]) {
            $product = $owner->sanPhams()->create([
                'ma_san_pham' => $slug, 'ten' => 'Sách '.$slug, 'slug' => $slug, 'gia_ban' => $price,
            ]);
            if ($linked) {
                $product->hocPhans()->attach($course);
            }
            $products[$slug] = $product;
        }

        $this->get('/san-pham')->assertOk()->assertSee('5 sản phẩm');
        foreach ([
            ['danh_muc='.$category->id, 4],
            ['hoc_phan=HP001', 4],
            ['gia_min=50000&gia_max=80000', 4],
            ['gia_min=0', 5],
            ['gia_max=0', 0],
        ] as [$query, $total]) {
            $response = $this->get('/san-pham?'.$query)->assertOk();
            $this->assertSame($total, $response->viewData('products')->total());
        }

        $query = 'danh_muc='.$category->id.'&hoc_phan=HP001&gia_min=00050000&gia_max=80000';
        $response = $this->get('/san-pham?'.$query)->assertOk();
        $this->assertSame([$products['upper']->id, $products['lower']->id], $response->viewData('products')->getCollection()->modelKeys());
        $response->assertSee('name="hoc_phan" value="HP001"', false)
            ->assertSee('name="gia_min" value="50000"', false)
            ->assertDontSee('name="page"', false);

        $this->get('/san-pham?q=giao+trinh&gia_min=0&gia_max=999999&danh_muc[]=1')
            ->assertStatus(422)->assertHeaderMissing('Location')
            ->assertSee('value="giao trinh"', false)->assertSee('name="gia_min" value="0"', false);
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_return_html_422_without_redirect(string $query, string $field): void
    {
        $this->assertInvalidFilterResponse($query, [$field]);
    }

    public static function invalidFilters(): array
    {
        return [
            'range inverted' => ['gia_min=2&gia_max=1', 'gia_max'],
            'price overflow' => ['gia_max=9223372036854775808', 'gia_max'],
            'non-whitespace trimmed by Laravel' => ['gia_min=%CD%8F1', 'gia_min'],
            'missing course' => ['hoc_phan=HP404', 'hoc_phan'],
            'nested category array' => ['danh_muc%5Ba%5D%5Bb%5D=1', 'danh_muc'],
            'category NUL is not blank' => ['danh_muc=%00', 'danh_muc'],
            'course NUL is not blank' => ['hoc_phan=%00', 'hoc_phan'],
            'minimum NUL is not blank' => ['gia_min=%00', 'gia_min'],
            'maximum NUL is not blank' => ['gia_max=%20%00%E2%80%83', 'gia_max'],
            'standalone U+0001' => ['hoc_phan=%01', 'hoc_phan'],
            'standalone U+001B' => ['gia_min=%1B', 'gia_min'],
            'standalone U+007F' => ['gia_max=%7F', 'gia_max'],
            'standalone U+034F' => ['hoc_phan=%CD%8F', 'hoc_phan'],
            'trailing U+034F' => ['gia_max=10%CD%8F', 'gia_max'],
            'standalone U+0301' => ['hoc_phan=%CC%81', 'hoc_phan'],
            'invalid UTF-8' => ['hoc_phan=%FF', 'hoc_phan'],
            'price array' => ['gia_max[]=1', 'gia_max'],
        ];
    }

    #[DataProvider('embeddedControls')]
    public function test_rejects_controls_in_otherwise_valid_filters(string $control, int $position): void
    {
        $category = DanhMuc::create(['ten' => 'Giáo trình', 'slug' => 'giao-trinh']);
        $course = HocPhan::create(['ten' => 'Lập trình', 'ma_hoc_phan' => 'HP001']);
        foreach ([
            'danh_muc' => '0'.$category->id,
            'hoc_phan' => $course->ma_hoc_phan,
            'gia_min' => '10',
            'gia_max' => '20',
        ] as $field => $valid) {
            $value = substr_replace($valid, $control, $position, 0);
            $this->assertInvalidFilterResponse($field.'='.rawurlencode($value), [$field]);
        }
    }

    public static function embeddedControls(): array
    {
        return [
            'leading NUL' => ["\0", 0],
            'trailing NUL' => ["\0", PHP_INT_MAX],
            'internal NUL' => ["\0", 1],
            'internal U+0001' => ["\x01", 1],
            'internal U+001B' => ["\x1B", 1],
            'internal U+007F' => ["\x7F", 1],
            'leading U+034F' => ["\u{034F}", 0],
            'trailing U+034F' => ["\u{034F}", PHP_INT_MAX],
        ];
    }

    public function test_missing_empty_and_whitespace_filters_leave_the_catalog_unfiltered(): void
    {
        $fields = ['danh_muc', 'hoc_phan', 'gia_min', 'gia_max'];
        foreach ([null, '', " \t\n\v\f\r", "\u{0085}\u{00A0}\u{2003}"] as $value) {
            $url = $value === null ? '/san-pham' : '/san-pham?'.http_build_query(array_fill_keys($fields, $value));
            $this->get($url)->assertOk()->assertViewHas('catalogFilters', []);
        }
    }

    public function test_disabled_options_are_rejected_and_do_not_appear_in_filters(): void
    {
        $category = DanhMuc::create(['ten' => 'Hidden category', 'slug' => 'hidden', 'trang_thai' => 'vo_hieu_hoa']);
        HocPhan::create(['ten' => 'Hidden course', 'ma_hoc_phan' => 'HP99', 'trang_thai' => 'vo_hieu_hoa']);
        $this->assertInvalidFilterResponse('danh_muc='.$category->id.'&hoc_phan=HP99', ['danh_muc', 'hoc_phan'])
            ->assertDontSee('Hidden category')->assertDontSee('Hidden course');
    }

    public function test_multiple_nul_filters_report_each_field(): void
    {
        $fields = ['danh_muc', 'hoc_phan', 'gia_min', 'gia_max'];
        $this->assertInvalidFilterResponse(http_build_query(array_fill_keys($fields, "\0")), $fields)
            ->assertSee('không được chứa ký tự điều khiển.');
    }

    public function test_invalid_filter_preserves_valid_filters_and_a_corrected_request_returns_matching_products(): void
    {
        $category = DanhMuc::create(['ten' => 'Giáo trình', 'slug' => 'giao-trinh']);
        $course = HocPhan::create(['ten' => 'Lập trình', 'ma_hoc_phan' => 'HP001']);
        $product = $category->sanPhams()->create([
            'ma_san_pham' => 'book', 'ten' => 'Sách lập trình', 'slug' => 'book', 'gia_ban' => 10,
        ]);
        $product->hocPhans()->attach($course);
        $query = http_build_query([
            'danh_muc' => "\u{2003}0".$category->id."\t",
            'hoc_phan' => " \t".$course->ma_hoc_phan."\u{00A0}",
            'gia_min' => "\u{0085}000\r",
        ]);

        $this->assertInvalidFilterResponse($query.'&gia_max=%00&q=lap+trinh', ['gia_max'])
            ->assertSee('Giá đến không được chứa ký tự điều khiển.')
            ->assertViewHas('catalogFilters', [
                'danh_muc' => $category->id, 'gia_min' => 0, 'hoc_phan' => 'HP001',
            ])
            ->assertSee('name="gia_min" value="0"', false)
            ->assertSee('value="lap trinh"', false);

        $response = $this->get('/san-pham?'.$query.'&gia_max=0010&q=lap+trinh')->assertOk();
        $this->assertSame([$product->id], $response->viewData('products')->getCollection()->modelKeys());
    }

    private function assertInvalidFilterResponse(string $query, array $fields): TestResponse
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $response = $this->get('/san-pham?'.$query);
            $queries = array_column(DB::getQueryLog(), 'query');
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $response->assertStatus(422)
            ->assertHeader('Content-Type', 'text/html; charset=utf-8')
            ->assertHeaderMissing('Location')
            ->assertViewMissing('products')
            ->assertDontSee("\0", false)
            ->assertDontSee('%00', false)
            ->assertDontSee('SQLSTATE')
            ->assertDontSee('Stack trace:');

        foreach ($fields as $field) {
            $response->assertSee('id="catalog-'.$field.'-error"', false);
        }
        foreach ($queries as $sql) {
            $this->assertDoesNotMatchRegularExpression('/\b(?:from|join)\s+[`"\[]?san_pham\b/i', $sql);
        }

        return $response;
    }

    public function test_combined_navigation_preserves_only_the_intended_search_and_filters(): void
    {
        $catalog = $this->mock(ProductCatalogService::class);
        $product = new SanPham(['ten' => 'Sách kiểm thử', 'slug' => 'sach-kiem-thu', 'gia_ban' => 50_000]);
        $catalog->shouldReceive('paginate')->once()
            ->with('giao trinh', ['gia_min' => 0, 'gia_max' => 80_000, 'sort' => 'old'])
            ->andReturn(new LengthAwarePaginator([$product], 30, 12, 2, ['path' => route('catalog.index')]));
        $catalog->shouldReceive('filterOptions')->once()->andReturn(['catalogCategories' => [], 'catalogCourses' => []]);

        $response = $this->get('/san-pham?q=giao%20%20trinh&gia_min=000&gia_max=80000&page=2&sort=old&extra[]=1');

        $response->assertOk()->assertDontSee('name="page"', false)
            ->assertSee('name="q" value="giao trinh"', false)
            ->assertSee('name="gia_min" value="0"', false)
            ->assertSee('href="'.e(route('catalog.index', ['gia_min' => 0, 'gia_max' => 80000, 'sort' => 'old'])).'"', false)
            ->assertSee('href="'.e(route('catalog.index', ['q' => 'giao trinh', 'sort' => 'old'])).'"', false)
            ->assertSee('href="'.e(route('catalog.index', ['q' => 'giao trinh', 'sort' => 'old', 'gia_max' => 80000])).'"', false);
        $next = $response->viewData('products')->nextPageUrl();
        parse_str((string) parse_url($next, PHP_URL_QUERY), $query);
        $this->assertSame(['gia_min' => '0', 'gia_max' => '80000', 'sort' => 'old', 'q' => 'giao trinh', 'page' => '3'], $query);
    }

    #[DataProvider('priceRanges')]
    public function test_clearing_the_price_range_keeps_the_keyword_category_and_course(array $prices): void
    {
        $category = DanhMuc::create(['ten' => 'Giáo trình', 'slug' => 'giao-trinh']);
        $course = HocPhan::create(['ten' => 'Lập trình', 'ma_hoc_phan' => 'HP001']);
        $expected = [
            'q' => 'giao trinh',
            'danh_muc' => (string) $category->id,
            'hoc_phan' => $course->ma_hoc_phan,
        ];
        $catalog = $this->partialMock(ProductCatalogService::class);
        $catalog->shouldReceive('paginate')->once()
            ->with('giao trinh', ['danh_muc' => $category->id] + $prices + ['hoc_phan_id' => $course->id])
            ->andReturn(new LengthAwarePaginator([], 0, 12, 2, ['path' => route('catalog.index')]));

        $response = $this->get(route('catalog.index', $expected + $prices + ['page' => 2]));

        $response->assertOk();
        $document = new DOMDocument();
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $links = (new DOMXPath($document))->query('//section[@aria-labelledby="catalog-filter-heading"]//a');
        $actual = [];
        ksort($expected);
        $catalogPath = parse_url(route('catalog.index'), PHP_URL_PATH);
        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            $this->assertSame($catalogPath, parse_url($href, PHP_URL_PATH));
            parse_str((string) parse_url($href, PHP_URL_QUERY), $query);
            ksort($query);
            $actual[trim($link->textContent)][] = $query;
        }
        if ($prices === []) {
            $this->assertArrayNotHasKey('Xóa khoảng giá', $actual);
        } else {
            $this->assertContains($expected, array_merge(...array_values($actual)), 'FilterPanel must offer a GET link that clears both price bounds.');
            $this->assertSame([$expected], $actual['Xóa khoảng giá'] ?? []);
        }

        foreach (['gia_min' => 'Xóa lọc Giá từ', 'gia_max' => 'Xóa lọc Giá đến'] as $field => $label) {
            if (isset($prices[$field])) {
                $remaining = $expected + array_map('strval', array_diff_key($prices, [$field => true]));
                ksort($remaining);
                $this->assertSame([$remaining], $actual[$label] ?? []);
            }
        }
        $this->assertSame([['q' => 'giao trinh']], $actual['Xóa bộ lọc'] ?? []);
    }

    public static function priceRanges(): array
    {
        return [
            'both bounds' => [['gia_min' => 50_000, 'gia_max' => 80_000]],
            'minimum only' => [['gia_min' => 50_000]],
            'maximum only' => [['gia_max' => 80_000]],
            'zero minimum' => [['gia_min' => 0]],
            'zero maximum' => [['gia_max' => 0]],
            'no price bounds' => [[]],
        ];
    }

    public function test_clearing_filters_keeps_non_filter_query_parameters_and_resets_page(): void
    {
        $category = DanhMuc::create(['ten' => 'Giáo trình', 'slug' => 'giao-trinh']);
        $response = $this->get('/san-pham?'.http_build_query([
            'danh_muc' => $category->id,
            'gia_min' => 0,
            'sort' => 'old',
            'page' => 2,
        ]))->assertOk();

        $document = new DOMDocument();
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $links = (new DOMXPath($document))->query(
            '//section[@aria-labelledby="catalog-filter-heading"]//a[normalize-space(.)="Xóa bộ lọc"]'
        );
        $this->assertSame(1, $links->length);
        $href = $links->item(0)->getAttribute('href');
        $this->assertSame('/san-pham', parse_url($href, PHP_URL_PATH));
        parse_str((string) parse_url($href, PHP_URL_QUERY), $query);

        $this->assertSame(['sort' => 'old'], $query);
    }
}
