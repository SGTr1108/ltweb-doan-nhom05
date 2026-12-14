<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsCustomer;
use App\Http\Middleware\PreserveProductSearchKeyword;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Capture PG02's keyword before TrimStrings and ConvertEmptyStringsToNull.
        $middleware->prepend(PreserveProductSearchKeyword::class);

        $middleware->append(
            \App\Http\Middleware\SecurityHeaders::class
        );

        $middleware->validateCsrfTokens(except: [
            'thanh-toan/momo/ipn',
        ]);

        $middleware->alias([
            'active' => EnsureAccountIsActive::class,
            'admin' => EnsureUserIsAdmin::class,
            'customer' => EnsureUserIsCustomer::class,
        ]);

        $middleware->redirectGuestsTo(
            fn (Request $request): string => url('/dang-nhap')
        );

        $middleware->redirectUsersTo(
            fn (Request $request): string =>
                $request->user()?->laAdmin()
                    ? url('/admin')
                    : url('/')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn ($request, $exception) =>
                \App\Support\ApiExceptionRenderer::shouldRenderJson($request)
        );

        $exceptions->dontReport([
            \App\Exceptions\BusinessException::class,
        ]);

        $exceptions->render(
            function (
                \App\Exceptions\BusinessException $exception,
                \Illuminate\Http\Request $request
            ) {
                if (
                    \App\Support\ApiExceptionRenderer::shouldRenderJson($request)
                ) {
                    return \App\Support\ApiResponse::error(
                        $exception->getMessage(),
                        $exception->errorCode,
                        $exception->httpStatus,
                        $exception->errors
                    );
                }

                return response()->view(
                    'errors.' . (
                        in_array($exception->httpStatus, [403, 404], true)
                            ? $exception->httpStatus
                            : 'business'
                    ),
                    ['message' => $exception->getMessage()],
                    $exception->httpStatus
                );
            }
        );

        $exceptions->respond(
            function ($response, $exception, $request) {
                return \App\Support\ApiExceptionRenderer::render(
                    $exception,
                    $request,
                    $response
                );
            }
        );
    })->create();
