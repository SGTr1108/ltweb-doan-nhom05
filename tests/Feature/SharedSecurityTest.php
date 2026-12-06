<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SharedSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.debug' => false,
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);

        Route::middleware(['web', 'auth', 'active'])
            ->get('/__test/security/account', fn () => 'OK');

        Route::middleware(['web', 'auth', 'active', 'admin'])
            ->get('/__test/security/admin', fn () => 'OK');

        Route::middleware(['web', 'auth', 'active', 'customer'])
            ->get('/__test/security/customer', fn () => 'OK');

        Route::middleware(['web', 'guest'])
            ->get('/__test/security/guest', fn () => 'OK');

        Route::middleware(['web', 'throttle:login'])
            ->post('/__test/security/login', fn () => 'OK');

        Route::middleware('web')
            ->get('/__test/security/headers', fn () =>
                response('OK', 200, [
                    'Content-Type' => 'text/html',
                ])
            );
    }

    private function makeUser(
        string $role = 'customer',
        string $status = 'hoat_dong'
    ): User {
        $user = new User();

        $user->forceFill([
            'id' => 999,
            'name' => 'Security Test',
            'email' => 'security@example.test',
            'vai_tro' => $role,
            'trang_thai' => $status,
        ]);

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/__test/security/account')
            ->assertRedirect(url('/dang-nhap'));
    }

    public function test_guest_json_request_returns_401(): void
    {
        $this->getJson('/__test/security/account')
            ->assertUnauthorized();
    }

    #[DataProvider('roleCases')]
    public function test_role_access(
        string $role,
        string $target,
        int $expected
    ): void {
        $this->actingAs($this->makeUser($role))
            ->get('/__test/security/'.$target)
            ->assertStatus($expected);
    }

    public static function roleCases(): array
    {
        return [
            ['customer', 'account', 200],
            ['admin', 'account', 200],
            ['customer', 'customer', 200],
            ['admin', 'admin', 200],
            ['customer', 'admin', 403],
            ['admin', 'customer', 403],
        ];
    }

    public function test_disabled_account_is_rejected(): void
    {
        $this->actingAs(
            $this->makeUser('customer', 'vo_hieu_hoa')
        );

        $this->get('/__test/security/account')
            ->assertForbidden();

        $this->assertGuest('web');
    }

    public function test_authenticated_customer_redirect(): void
    {
        $this->actingAs($this->makeUser('customer'))
            ->get('/__test/security/guest')
            ->assertRedirect(url('/'));
    }

    public function test_authenticated_admin_redirect(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->get('/__test/security/guest')
            ->assertRedirect(url('/admin'));
    }

    public function test_login_rate_limit_returns_429(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/__test/security/login', [
                'email' => 'rate-limit@example.test',
            ])->assertOk();
        }

        $this->postJson('/__test/security/login', [
            'email' => 'rate-limit@example.test',
        ])->assertStatus(429)
          ->assertHeader('Retry-After');
    }

    public function test_security_headers_are_present(): void
    {
        $this->get('/__test/security/headers')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader(
                'Referrer-Policy',
                'strict-origin-when-cross-origin'
            )
            ->assertHeader(
                'Permissions-Policy',
                'camera=(), microphone=(), geolocation=(self)'
            );
    }

    public function test_production_https_security_headers(): void
    {
        $this->app->instance('env', 'production');

        $response = $this->get(
            'https://localhost/__test/security/headers'
        );

        $response->assertOk()
            ->assertHeader(
                'Strict-Transport-Security',
                'max-age=31536000'
            )
            ->assertHeader('Content-Security-Policy');

        $csp = $response->headers->get(
            'Content-Security-Policy'
        );

        $this->assertStringContainsString(
            "script-src 'self'",
            $csp
        );

        $this->assertStringContainsString(
            "frame-ancestors 'none'",
            $csp
        );

        $this->assertStringNotContainsString(
            "script-src 'self' 'unsafe-inline'",
            $csp
        );
    }

    public function test_password_hashing(): void
    {
        config(['hashing.bcrypt.rounds' => 12]);

        $password = 'Security@Test2026';
        $hash = Hash::make($password);

        $this->assertNotSame($password, $hash);
        $this->assertTrue(Hash::check($password, $hash));
        $this->assertFalse(Hash::check('wrong-password', $hash));

        $info = password_get_info($hash);

        $this->assertSame('bcrypt', $info['algoName']);
        $this->assertSame(12, $info['options']['cost']);
    }

    public function test_csrf_protection_and_exact_ipn_exception(): void
    {
        $this->app->instance('env', 'local');

        Route::middleware('web')->post(
            '/__test/security/protected',
            fn () => 'OK'
        );

        Route::middleware('web')->post(
            '/thanh-toan/momo/ipn',
            fn () => 'TEST IPN'
        );

        Route::middleware('web')->post(
            '/thanh-toan/momo/ipn/extra',
            fn () => 'OK'
        );

        $this->post('/__test/security/protected')
            ->assertStatus(419);

        $this->post('/thanh-toan/momo/ipn/extra')
            ->assertStatus(419);

        $this->post('/thanh-toan/momo/ipn')
            ->assertOk()
            ->assertSee('TEST IPN');

        $this->withSession(['_token' => 'test-csrf-token'])
            ->post('/__test/security/protected', [
                '_token' => 'test-csrf-token',
            ])
            ->assertOk();

        $this->assertSame(
            ['thanh-toan/momo/ipn'],
            array_values(
                app(ValidateCsrfToken::class)->getExcludedPaths()
            )
        );
    }
}
