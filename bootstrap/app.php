<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'zero.trust' => \App\Http\Middleware\ZeroTrustMiddleware::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'ip.access' => \App\Http\Middleware\CheckIpAccess::class,
            '2fa' => \App\Http\Middleware\CheckTwoFactor::class,
            'subaccount.can' => \App\Http\Middleware\CheckSubAccountPermission::class,
        ]);
        $middleware->preventRequestForgery([
            'payment/invoices/*/*/callback',
            'payment/webhooks/*',
        ]);
        $middleware->append(\App\Http\Middleware\CheckIpAccess::class);
        $middleware->append(\App\Http\Middleware\SecureHeadersMiddleware::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
