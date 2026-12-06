<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SharedFrontendTest extends TestCase
{
    public function test_vite_manifest_contains_required_assets(): void
    {
        $path = public_path('build/manifest.json');

        $this->assertFileExists($path);

        $manifest = json_decode(
            file_get_contents($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        foreach ([
            'resources/css/app.css',
            'resources/js/app.js',
        ] as $entry) {
            $this->assertArrayHasKey($entry, $manifest);

            $this->assertFileExists(
                public_path('build/'.$manifest[$entry]['file'])
            );
        }
    }

    public function test_customer_layout_renders(): void
    {
        Route::middleware('web')->get(
            '/__test/customer-layout',
            fn () => Blade::render(
                "@extends('layouts.app')
                 @section('title', 'Frontend Test')
                 @section('content')
                     <h1>Customer Layout Test</h1>
                 @endsection"
            )
        );

        $this->get('/__test/customer-layout')
            ->assertOk()
            ->assertSee('Customer Layout Test')
            ->assertSee('Student Bookstore')
            ->assertSee('csrf-token')
            ->assertSee('main-content');
    }

    public function test_admin_layout_renders(): void
    {
        Route::middleware('web')->get(
            '/__test/admin-layout',
            fn () => Blade::render(
                "@extends('layouts.admin')
                 @section('content')
                     <h1>Admin Layout Test</h1>
                 @endsection"
            )
        );

        $this->get('/__test/admin-layout')
            ->assertOk()
            ->assertSee('Admin Layout Test')
            ->assertSee('LTW01 Admin')
            ->assertSee('admin-sidebar')
            ->assertSee('admin-main');
    }

    public function test_shared_components_render(): void
    {
        Route::middleware('web')->get(
            '/__test/components',
            function () {
                $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
                    [1, 2],
                    10,
                    2
                );

                return Blade::render(
                    <<<'BLADE'
                    <x-breadcrumb :items="[['label' => 'Test']]" />
                    <x-button>Test Button</x-button>
                    <x-form-field name="email" label="Email" />
                    <x-validation-error name="email" />
                    <x-status-badge status="hoan_tat" />
                    <x-empty-state />
                    <x-loading-state />
                    <x-error-state />
                    <x-pagination :paginator="$paginator" />
                    <x-metric-card label="Doanh thu" value="100000" />
                    BLADE,
                    ['paginator' => $paginator]
                );
            }
        );

        $this->get('/__test/components')
            ->assertOk()
            ->assertSee('Test Button')
            ->assertSee('Email')
            ->assertSee('Hoàn tất')
            ->assertSee('Chưa có dữ liệu')
            ->assertSee('Đang tải dữ liệu')
            ->assertSee('Không thể tải dữ liệu')
            ->assertSee('pagination')
            ->assertSee('Doanh thu')
            ->assertSee('100000');
    }

    public function test_component_escapes_untrusted_content(): void
    {
        $html = Blade::render(
            '<x-button>{{ $content }}</x-button>',
            ['content' => '<script>alert(1)</script>']
        );

        $this->assertStringNotContainsString(
            '<script>',
            $html
        );

        $this->assertStringContainsString(
            '&lt;script&gt;',
            $html
        );
    }

    #[DataProvider('errorPages')]
    public function test_error_page_returns_correct_status(
        int $status,
        string $title
    ): void {
        config(['app.debug' => false]);

        Route::middleware('web')->get(
            '/__test/error/'.$status,
            fn () => abort($status)
        );

        $this->get('/__test/error/'.$status)
            ->assertStatus($status)
            ->assertSee($title)
            ->assertSee('Student Bookstore')
            ->assertDontSee('Stack trace');
    }

    public static function errorPages(): array
    {
        return [
            [403, 'Không có quyền truy cập'],
            [404, 'Không tìm thấy trang'],
            [419, 'Phiên làm việc hết hạn'],
            [429, 'Quá nhiều yêu cầu'],
            [500, 'Lỗi hệ thống'],
            [503, 'Hệ thống đang bảo trì'],
        ];
    }

    public function test_unknown_url_returns_custom_404(): void
    {
        config(['app.debug' => false]);

        $this->get('/__nonexistent_ltw01_page')
            ->assertNotFound()
            ->assertSee('Không tìm thấy trang');
    }
}
