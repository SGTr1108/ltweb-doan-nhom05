<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\DeliveryQuote;
use App\Enums\HinhThucNhanHang;
use App\Exceptions\BusinessException;
use App\Support\ApiResponse;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SharedIntegrationTest extends TestCase
{
    public function test_success_response(): void
    {
        Route::get('/api/v1/_test/success', fn () =>
            ApiResponse::success(['id' => 1])
        );

        $this->getJson('/api/v1/_test/success')
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Success',
                'data' => ['id' => 1],
            ]);
    }

    public function test_created_response(): void
    {
        Route::get('/api/v1/_test/created', fn () =>
            ApiResponse::created(['id' => 1])
        );

        $this->getJson('/api/v1/_test/created')
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', 1);
    }

    public function test_no_content_response(): void
    {
        Route::get('/api/v1/_test/empty', fn () =>
            ApiResponse::noContent()
        );

        $this->getJson('/api/v1/_test/empty')
            ->assertNoContent();
    }

    public function test_paginated_response(): void
    {
        Route::get('/api/v1/_test/pagination', fn () =>
            ApiResponse::success(
                data: [['id' => 1]],
                links: ['next' => null],
                meta: ['total' => 1]
            )
        );

        $this->getJson('/api/v1/_test/pagination')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('links.next', null)
            ->assertJsonPath('data.0.id', 1);
    }

    public function test_business_exception(): void
    {
        Route::get('/api/v1/_test/conflict', function () {
            throw new BusinessException(
                'Insufficient stock.',
                'INSUFFICIENT_STOCK',
                409
            );
        });

        $this->getJson('/api/v1/_test/conflict')
            ->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', 'INSUFFICIENT_STOCK');
    }

    public function test_validation_exception(): void
    {
        Route::post('/api/v1/_test/validation', function (Request $request) {
            $request->validate([
                'so_luong' => ['required', 'integer', 'min:1'],
            ]);

            return ApiResponse::success();
        });

        $this->postJson('/api/v1/_test/validation', [
            'so_luong' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors(['so_luong']);
    }

    public static function errorStatuses(): array
    {
        return [
            [400, 'BAD_REQUEST'],
            [401, 'UNAUTHENTICATED'],
            [403, 'FORBIDDEN'],
            [404, 'NOT_FOUND'],
            [409, 'CONFLICT'],
            [419, 'CSRF_TOKEN_MISMATCH'],
            [429, 'TOO_MANY_REQUESTS'],
            [500, 'SERVER_ERROR'],
            [503, 'SERVICE_UNAVAILABLE'],
        ];
    }

    #[DataProvider('errorStatuses')]
    public function test_error_envelope(
        int $status,
        string $code
    ): void {
        Route::get('/api/v1/_test/error', function () use ($status) {
            abort($status, 'INTERNAL_TEST_DETAIL');
        });

        $this->get('/api/v1/_test/error')
            ->assertStatus($status)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', $code)
            ->assertJsonStructure([
                'success',
                'message',
                'error',
                'errors',
            ])
            ->assertDontSee('INTERNAL_TEST_DETAIL');
    }

    public function test_retry_after_header_is_preserved(): void
    {
        Route::get('/api/v1/_test/retry', function () {
            abort(429, 'Rate limited.', [
                'Retry-After' => '60',
            ]);
        });

        $this->getJson('/api/v1/_test/retry')
            ->assertStatus(429)
            ->assertHeader('Retry-After', '60')
            ->assertJsonPath('error', 'TOO_MANY_REQUESTS');
    }

    public function test_method_not_allowed_preserves_header(): void
    {
        Route::get('/api/v1/_test/method', fn () =>
            ApiResponse::success()
        );

        $response = $this->postJson('/api/v1/_test/method');

        $response
            ->assertStatus(405)
            ->assertHeader('Allow')
            ->assertJsonPath('error', 'METHOD_NOT_ALLOWED');

        $this->assertStringContainsString(
            'GET',
            $response->headers->get('Allow')
        );
    }

    public function test_unexpected_exception_hides_details(): void
    {
        config(['app.debug' => true]);

        Route::get('/api/v1/_test/unexpected', function () {
            throw new \RuntimeException('PRIVATE_TEST_SECRET');
        });

        $this->getJson('/api/v1/_test/unexpected')
            ->assertStatus(500)
            ->assertJsonPath('error', 'SERVER_ERROR')
            ->assertDontSee('PRIVATE_TEST_SECRET');
    }

    public function test_unknown_api_url_returns_json(): void
    {
        $this->get('/api/v1/_missing_endpoint')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', 'NOT_FOUND');
    }

    public function test_delivery_quote_expiry_boundary(): void
    {
        $expiry = new DateTimeImmutable('2026-12-06T12:00:00+00:00');

        $quote = new DeliveryQuote(
            method: HinhThucNhanHang::from('nhan_tai_cua_hang'),
            fee: 0,
            distanceMet: null,
            addressSnapshot: null,
            dormSnapshot: null,
            configVersion: null,
            configSnapshot: null,
            expiresAt: $expiry
        );

        $this->assertFalse(
            $quote->isExpired($expiry->modify('-1 second'))
        );

        $this->assertTrue(
            $quote->isExpired($expiry)
        );

        $this->assertTrue(
            $quote->isExpired($expiry->modify('+1 second'))
        );
    }

    public function test_shared_dtos_are_readonly(): void
    {
        $names = [
            'MergeResult',
            'DeliveryQuote',
            'PaymentInitResult',
            'RefundReason',
            'VerifiedGatewayResult',
            'ExpiryResult',
        ];

        foreach ($names as $name) {
            $class = new \ReflectionClass('App\\DTOs\\'.$name);

            $this->assertTrue($class->isReadOnly());
            $this->assertTrue($class->isFinal());
        }
    }

    public function test_service_contracts_exist(): void
    {
        $contracts = [
            'GioHangServiceInterface' => ['hopNhatGioKhach'],
            'GiaoHangServiceInterface' => ['tinhPhi'],
            'ThanhToanServiceInterface' => ['khoiTaoMoMo'],
            'HoanTienServiceInterface' => ['taoYeuCau'],
            'DonHangServiceInterface' => [
                'chuyenTrangThai',
                'timChiTietDonDaHoanTat',
                'huyDonHetHan',
            ],
            'TonKhoServiceInterface' => ['dieuChinh'],
            'SanPhamServiceInterface' => ['laySanPhamLienQuan'],
        ];

        foreach ($contracts as $name => $methods) {
            $class = 'App\\Contracts\\'.$name;

            $this->assertTrue(interface_exists($class));

            foreach ($methods as $method) {
                $this->assertTrue(method_exists($class, $method));
            }
        }
    }

    public function test_ic09_review_relation(): void
    {
        $relation = (new \App\Models\SanPham())->danhGias();

        $this->assertInstanceOf(HasMany::class, $relation);
        $this->assertInstanceOf(
            \App\Models\DanhGia::class,
            $relation->getRelated()
        );
    }

    public function test_api_http_contains_all_17_templates(): void
    {
        $content = file_get_contents(base_path('api.http'));

        preg_match_all(
            '/^### (API\d{2})\b/m',
            $content,
            $matches
        );

        $expected = array_map(
            fn (int $id) => sprintf('API%02d', $id),
            range(1, 17)
        );

        $this->assertSame($expected, $matches[1]);
    }
}
