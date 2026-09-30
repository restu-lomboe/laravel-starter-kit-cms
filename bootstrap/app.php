<?php

use App\Http\Middleware\BypassPasswordConfirmForPasskeys;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureAuthenticated;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureTenantCompany;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.login' => EnsureAuthenticated::class,
            'permission' => CheckPermission::class,
            'superadmin' => EnsureSuperAdmin::class,
            'tenant' => EnsureTenantCompany::class,
            'password.confirm' => BypassPasswordConfirmForPasskeys::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
