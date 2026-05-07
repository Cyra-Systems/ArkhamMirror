<?php

use App\Frame\Http\Middleware\SecurityHeaders;
use App\Frame\Http\Middleware\TenantContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append([
            SecurityHeaders::class,
        ]);

        $middleware->web(append: [
            TenantContext::class,
        ]);

        $middleware->api(append: [
            TenantContext::class,
        ]);

        $middleware->throttleApi(); // 60 req/min per IP/user by default
        $middleware->statefulApi(); // Enable Sanctum stateful + EnsureFrontendRequestsAreStateful
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Sentry integration: report unhandled exceptions when DSN is configured.
        if (function_exists('\\Sentry\\Laravel\\Integration::handles')) {
            $exceptions->reportable(function (\Throwable $e) {
                if (app()->bound('sentry') && (string) env('SENTRY_LARAVEL_DSN', '') !== '') {
                    \Sentry\Laravel\Integration::captureUnhandledException($e);
                }
            });
        }
    })->create();
