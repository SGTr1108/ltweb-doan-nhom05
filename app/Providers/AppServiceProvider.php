<?php

namespace App\Providers;

use App\Contracts\GiaoHangServiceInterface;
use App\Contracts\HoanTienServiceInterface;
use App\Contracts\SanPhamServiceInterface;
use App\Contracts\ThanhToanServiceInterface;
use App\Services\DeliveryQuoteService;
use App\Services\HoanTienService;
use App\Services\ProductCatalogService;
use App\Services\ThanhToanService;
use App\Contracts\DonHangServiceInterface;
use App\Contracts\GioHangServiceInterface;
use App\Contracts\TonKhoServiceInterface;
use App\Services\DonHangService;
use App\Services\GioHangService;
use App\Services\TonKhoService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            GiaoHangServiceInterface::class,
            DeliveryQuoteService::class
        );

        $this->app->bind(
            HoanTienServiceInterface::class,
            HoanTienService::class
        );

        $this->app->bind(
            ThanhToanServiceInterface::class,
            ThanhToanService::class
        );

        $this->app->bind(
            SanPhamServiceInterface::class,
            ProductCatalogService::class
        );
        $this->app->singleton(TonKhoServiceInterface::class, TonKhoService::class);
        $this->app->singleton(GioHangServiceInterface::class, GioHangService::class);
        $this->app->singleton(DonHangServiceInterface::class, DonHangService::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        $identity = static function (Request $request): string {
            return $request->user()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.$request->ip();
        };

        RateLimiter::for('login', function (Request $request) {
            $input = $request->input('email', '');

            $email = is_string($input)
                ? Str::lower(trim($input))
                : '';

            return [
                Limit::perMinute(5)->by(
                    'login:'.hash(
                        'sha256',
                        $email.'|'.$request->ip()
                    )
                ),
                Limit::perMinute(30)->by(
                    'login-ip:'.$request->ip()
                ),
            ];
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)
                ->by('register:'.$request->ip());
        });

        foreach ([
            'contact' => 5,
            'api-read' => 120,
            'api-write' => 30,
            'checkout' => 10,
            'payment' => 10,
        ] as $name => $maximum) {
            RateLimiter::for(
                $name,
                fn (Request $request) => Limit::perMinute($maximum)
                    ->by($name.':'.$identity($request))
            );
        }
    }
}
