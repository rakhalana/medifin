<?php

use App\Http\Middleware\EnsureUserIsActiveMiddleware;
use App\Http\Middleware\EnsureVendorApproved;
use App\Http\Middleware\IdleTimeoutMiddleware;
use App\Http\Middleware\RequestIdMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware(['web', 'auth', 'role:vendor'])
                ->prefix('vendor')
                ->name('vendor.')
                ->group(base_path('routes/vendor.php'));

            Route::middleware(['web', 'auth', 'role:admin'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render / cloud reverse proxy TLS headers
        $middleware->trustProxies(at: '*');

        $middleware->append([
            RequestIdMiddleware::class,
            SecurityHeadersMiddleware::class,
        ]);

        $middleware->web(append: [
            SetLocaleMiddleware::class,
            EnsureUserIsActiveMiddleware::class,
            IdleTimeoutMiddleware::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'vendor.approved' => EnsureVendorApproved::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*')
                || $request->is('internal/*')
                || $request->expectsJson(),
        );
    })->create();

$vercelFlag = $_ENV['VERCEL'] ?? $_SERVER['VERCEL'] ?? getenv('VERCEL');
if (is_string($vercelFlag) && $vercelFlag !== '') {
    $vercelStorage = '/tmp/storage';
    foreach ([
        $vercelStorage,
        $vercelStorage.'/app/public',
        $vercelStorage.'/app/private',
        $vercelStorage.'/fonts',
        $vercelStorage.'/framework/cache/data',
        $vercelStorage.'/framework/sessions',
        $vercelStorage.'/framework/testing',
        $vercelStorage.'/framework/views',
        $vercelStorage.'/logs',
    ] as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }

    $app->useStoragePath($vercelStorage);
}

return $app;
