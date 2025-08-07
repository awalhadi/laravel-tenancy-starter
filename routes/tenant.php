<?php

declare(strict_types=1);

use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\Tenant\SetEmailSettingsMiddleware;
use App\Http\Middleware\CheckForDisabledMode;
use App\Http\Controllers\Api\V1\Tenant\User\UserController;
use App\Http\Controllers\Api\V1\Tenant\Tax\TaxController;
use App\Http\Controllers\Api\V1\Tenant\Roles\RolesController;
use App\Http\Controllers\Api\V1\Tenant\Customer\CustomerController;
use App\Http\Controllers\Api\V1\Tenant\Common\StateController;
use App\Http\Controllers\Api\V1\Tenant\Common\CountryController;
use App\Http\Controllers\Api\V1\Tenant\Common\CityController;
use App\Http\Controllers\Api\V1\Tenant\Category\CategoryController;
use App\Http\Controllers\Api\V1\Tenant\Auth\AuthController;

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

    Route::prefix('api/v1/tenant-service')->group(function () {

        Route::get('/', function () {
            return 'This is your multi-tenant application. The id of the current tenant is ' . tenant('id');
        });
        /* ------------------------ Common Utils ----------------------- */
        Route::get('countries', CountryController::class)->withoutMiddleware(['api.validate']);
        Route::get('states', StateController::class)->withoutMiddleware(['api.validate']);
        Route::get('cities', CityController::class)->withoutMiddleware(['api.validate']);
        /* ------------------------------------------------------------- */

        /* ------------------------ Authentication ----------------------- */
        Route::group(['prefix' => 'auth'], function () {
            Route::post('login', [AuthController::class, 'login']);

            // Update Fist Login
            Route::post('update-fist-login', [AuthController::class, 'updateFirstLogin']);

            // Forget & reset password
            Route::post('send-reset-password-link', [AuthController::class, 'sendResetPasswordLink']);
            Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('reset.password');
            Route::post('onetime-magic-login', [AuthController::class, 'oneTimeMagicLogin'])->name('onetime.magic.login');
            
            // Email verification
            Route::post('send-verification-email', [AuthController::class, 'sendVerificationEmail']);

            Route::group(['middleware' => 'auth:api'], function () {
                Route::get('logout', [AuthController::class, 'logout']);
                Route::get('auth-user', [AuthController::class, 'authUser']);
                Route::get('email/resend', [AuthController::class, 'resend'])->name('verification.resend');
            });
            //            email/verify
            Route::get('process-email-verification', [AuthController::class, 'verify'])->name('verification.verify');
        });

        Route::get('unauthorized', function () {
            return response()->error('Unauthorized.', [], 401);
        })->name('unauthorized');
        /* -------------------------------------------------------------------------- */

        Route::group(['middleware' => 'auth:api'], function () {
            /* ------------------------ Role & Permission ------------------------------ */
            Route::get('get-permissions', [RolesController::class, 'getPermissions']);
            Route::apiResource('roles', RolesController::class);
            /* -------------------------------------------------------------------------- */

            /* ------------------------ Users ------------------------------ */
            Route::get('/users/all', [UserController::class, 'all']);
            Route::get('/users/trashed', [UserController::class, 'getAllTrashed']);
            Route::put('/users/trashed/{ids}/restore', [UserController::class, 'restore']);
            Route::delete('/users/trashed/{ids}/force-delete', [UserController::class, 'forceDelete']);
            Route::apiResource('users', UserController::class);
            /* ------------------------------------------------------------- */


            /* ------------------------ Customers ------------------------------ */
            Route::get('/customers/all', [CustomerController::class, 'all']);
            Route::get('/customers/total', [CustomerController::class, 'total']);
            Route::get('/customers/trashed', [CustomerController::class, 'getAllTrashed']);
            Route::put('/customers/trashed/{ids}/restore', [CustomerController::class, 'restore']);
            Route::delete('/customers/trashed/{ids}/force-delete', [CustomerController::class, 'forceDelete']);

            /* ------------------------ Category ------------------------------ */
            Route::resource('categories', CategoryController::class);
            // get slug for Category
            Route::post('/categories/get-slug', [CategoryController::class, 'getSlugForModel']);
            Route::post('categories/restore/{id}', [CategoryController::class, 'restore']);
            Route::delete('categories/force-delete/{id}', [CategoryController::class, 'forceDelete']);
            Route::post('categories/bulk-delete', [CategoryController::class, 'bulkDelete']);
            Route::post('categories/bulk-force-delete', [CategoryController::class, 'bulkForceDelete']);
            Route::post('categories/bulk-restore', [CategoryController::class, 'bulkRestore']);
            Route::post('categories/bulk-change-status', [CategoryController::class, 'bulkChangeStatus']);
            Route::post('categories/toggle-status/{id}', [CategoryController::class, 'toggleStatus']);
            /* ------------------------ Category ------------------------------ */


            /* ------------------------ Category ------------------------------ */
            Route::resource('taxes', TaxController::class);
            // get slug for Category
            Route::post('taxes/bulk-delete', [TaxController::class, 'bulkDelete']);
            Route::post('taxes/bulk-change-status', [TaxController::class, 'bulkChangeStatus']);
            Route::post('taxes/toggle-status/{id}', [TaxController::class, 'toggleStatus']);
            /* ------------------------ Category ------------------------------ */

            // download csv/excel
            Route::post('/customers/{type}/download', [CustomerController::class, 'downloadCsvExcel']);

            Route::apiResource('customers', CustomerController::class);
            /* ------------------------------------------------------------- */


        });


    });
});
