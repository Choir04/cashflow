<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$isVercel = getenv('VERCEL') === '1'
    || isset($_SERVER['VERCEL'])
    || isset($_ENV['VERCEL']);

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) use ($isVercel): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        if ($isVercel) {
            $middleware->trustProxies(at: '*');
        }
    })
    ->withExceptions(function (Exceptions $exceptions) use ($isVercel): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        if ($isVercel) {
            $exceptions->report(function (Throwable $e): void {
                error_log('[VERCEL_LARAVEL_ERROR] '.$e::class.': '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
            });
        }
    })->create();

if ($isVercel) {
    $app->useStoragePath('/tmp/storage');
}

return $app;
