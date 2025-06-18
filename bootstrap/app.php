<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Register global middleware (will be applied to every request)
        $middleware->append([
            \App\Http\Middleware\ForceJsonResponse::class,
//            \App\Http\Middleware\FormatJsonResponse::class,
        ]);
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

        //log the exceptions
        $exceptions->reportable(function (\Throwable $e) {
            try {
                log_error($e);
            } catch (\Throwable $loggingError) {
                // fallback to default logging
                logger()->error('Failed to log error', [
                    'original_error'    => $e->getMessage(),
                    'logging_error'     => $loggingError->getMessage(),
                    'file'              => $e->getFile(),
                    'line'              => $e->getLine(),
                    'trace'             => $e->getTraceAsString()
                ]);
            }
        });


        $exceptions->render(function (\Throwable $e, $request) {
            if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                return response()->json([
                    'status'    => false,
                    'message'   => $e->getMessage() ?: 'Unauthenticated.',
                    'data'      => [],
                ], 401);
            }

            //403
            if ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                return response()->json([
                    'status'    => false,
                    'message'   => $e->getMessage() ?: 'Forbidden.',
                    'data'      => [],
                ], 403);
            }

            if ($e instanceof \Illuminate\Validation\ValidationException) {
                return response()->json([
                    'status'    => false,
                    'message'   => $e->getMessage() ?: 'Validation Error.',
                    'data'      => $e->errors(),
                ], 422);
            }

            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                return response()->json([
                    'status'    => false,
                    'message'   => $e->getMessage() ?:'Resource not found.',
                    'data'      => [
                        'error'     => config('app.debug') ? ['error' => $e->getMessage()] : [],
                        'file'      => $e->getFile() ?: '',
                        'line'      => $e->getLine() ?: '',
                    ],
                ], 404);
            }

            if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                return response()->json([
                    'status'    => false,
                    'message'   => $e->getMessage() ?:'Not Found.',
                    'data'      => [
                        'error'     => config('app.debug') ? ['error' => $e->getMessage()] : [],
                        'file'      => $e->getFile() ?: '',
                        'line'      => $e->getLine() ?: '',
                    ],
                ], 404);
            }

            if ($e instanceof \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException) {
                return response()->json([
                    'status'    => false,
                    'message'   => $e->getMessage() ?: 'Method Not Allowed.',
                    'data'      => [
                        'error'     => config('app.debug') ? ['error' => $e->getMessage()] : [],
                        'file'      => $e->getFile() ?: '',
                        'line'      => $e->getLine() ?: '',
                    ],
                ], 405);
            }

            //TenantCouldNotBeIdentifiedOnDomainException
            if ($e instanceof TenantCouldNotBeIdentifiedOnDomainException) {
                return response()->json([
                    'status'    => false,
                    'message'   => 'Tenant could not be identified on domain.',
                    'data'      => [],
                ], 404);
            }

            //QueryException
            if ($e instanceof QueryException) {
                return response()->json([
                    'status'    => false,
                    'message'   => 'Database error.',
                    'data' => [
                        'error'     => config('app.debug') ? ['error' => $e->getMessage()] : [],
                        'file'      => $e->getFile(),
                        'line'      => $e->getLine(),
                        'trace'     => $e->getTraceAsString()
                    ],
                ], 500);
            }

            // Generic error handler
            return response()->json([
                'status'    => false,
                'message'   => config('app.debug') ? $e->getMessage() : 'Internal Server Error.',
                'data'      => config('app.debug') ? [
                    'file'      => $e->getFile(),
                    'line'      => $e->getLine(),
                    'trace'     => $e->getTraceAsString()
                ] : [],
            ], 500);

        });



    })->create();
