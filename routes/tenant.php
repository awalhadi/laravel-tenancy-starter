<?php

declare(strict_types=1);

use App\Http\Middleware\CheckForDisabledMode;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

//Tenant API Routes
Route::middleware([
    'api',
    'api.validate',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
//    SetTimezoneMiddleware::class,
//    SetEmailSettingsMiddleware::class,
    CheckForDisabledMode::class,
])->group(function () {
    Route::prefix('api/v1')->group(function () {

        Route::get('/', function () {
            return 'This is your multi-tenant application. The id of the current tenant is ' . tenant('id');
        });



    });
});
