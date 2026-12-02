<?php

use App\Http\Middleware\EnsureAccountIsNotLocked;
use App\Http\Middleware\RedirectToHttps;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '')),
        )));

        $usingTunnel = str_contains((string) env('APP_URL', ''), 'ngrok')
            || str_contains((string) env('APP_URL', ''), 'devtunnels.ms');

        $middleware->trustProxies(at: $usingTunnel ? '*' : ($trustedProxies === [] ? null : $trustedProxies));

        $middleware->web(prepend: [
            RedirectToHttps::class,
        ]);

        $middleware->web(append: [
            EnsureAccountIsNotLocked::class,
        ]);

        $middleware->alias([
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
