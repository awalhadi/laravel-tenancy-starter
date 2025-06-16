<?php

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
        $middleware->alias([
            'role'                          => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'                    => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission'            => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'auth.basic'                    => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
            'cache.headers'                 => \Illuminate\Http\Middleware\SetCacheHeaders::class,
            'can'                           => \Illuminate\Auth\Middleware\Authorize::class,
            'password.confirm'              => \Illuminate\Auth\Middleware\RequirePassword::class,
            'signed'                        => \Illuminate\Routing\Middleware\ValidateSignature::class,
            'throttle'                      => \Illuminate\Routing\Middleware\ThrottleRequests::class,
            'verified'                      => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            'tenant'                        => \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
            'tenant.prevent'                => \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
//            'tenant.config.set'          => \App\Http\Middleware\SetConfigFromSettingMiddleware::class,
//            'tenant.email'                  => \App\Http\Middleware\SetEmailSettingsMiddleware::class,
            'tenant.disabled'               => \App\Http\Middleware\CheckForDisabledMode::class,
            'api.validate'                  => \App\Http\Middleware\ApiValidateMiddleware::class,

        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
