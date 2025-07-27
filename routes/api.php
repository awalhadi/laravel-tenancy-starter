<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\V1\System\User\UserController;
use App\Http\Controllers\Api\V1\System\Tenant\TenantController;
use App\Http\Controllers\Api\V1\System\Settings\SystemSettingsController;
use App\Http\Controllers\Api\V1\System\Roles\RolesController;
use App\Http\Controllers\Api\V1\System\Plan\PlanController;
use App\Http\Controllers\Api\V1\System\Auth\AuthController;
use App\Http\Controllers\Api\V1\System\ActivityLog\ActivityLogController;

//Route::get('/user', function (Request $request) {
//    return $request->user();
//})->middleware('auth:api');

Route::prefix('v1/system')->group(function () {
    Route::get('unauthorized', function () {
        return response()->error('Unauthorized.', [], 401);
    })->name('unauthorized');

    Route::group(['prefix' => 'auth'], function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('get-verify-token',[AuthController::class,'getVerifyToken']);
        Route::put('check-email',[AuthController::class, 'checkEmail']);
        Route::post('login', [AuthController::class, 'login'])->middleware('api.validate');
//        Route::post('login-with-refresh-token', [AuthController::class, 'loginWithRefreshToken'])->middleware('api.validate');
//        Route::post('refresh-token', [AuthController::class, 'refreshToken'])->middleware('api.validate');

        // Forget & reset password
        Route::post('send-reset-password-link', [AuthController::class, 'sendResetPasswordLink'])->middleware('api.validate');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('reset.password')->middleware('api.validate');
        Route::post('onetime-magic-login', [AuthController::class, 'oneTimeMagicLogin'])->name('onetime.magic.login')->middleware('api.validate');

        Route::middleware(['api.validate','auth:api'])->group(function () {
            Route::get('logout', [AuthController::class, 'logout']);
            Route::get('auth-user', [AuthController::class, 'authUser']);
        });

    });

    Route::middleware(['auth:api'])->group(function () {
        /* ------------------------ Role & Permission ------------------------------ */
        Route::get('get-permissions', [RolesController::class, 'getPermissions']);
        Route::get('get-all-permissions',[RolesController::class, 'getAllPermissions']);
        Route::apiResource('roles', RolesController::class);
        /* -------------------------------------------------------------------------- */

        /* ------------------------ Users ------------------------------ */
        Route::get('all-users', [UserController::class, 'allUsers']);
        Route::apiResource('users', UserController::class);
        /* ------------------------------------------------------------- */

        /* ------------------------ Tenants ------------------------------ */
        Route::put('tenants/{id}', [TenantController::class, 'restore']);
        Route::delete('tenants/{id}/force-delete', [TenantController::class, 'forceDelete']);
        Route::put('tenants/{id}/update', [TenantController::class, 'update']);
//        Route::post('tenants/{id}/login', [TenantController::class, 'loginToTenant']);
        Route::post('tenants/disable',[TenantController::class,'disableTenants']);
        Route::post('tenants/restore',[TenantController::class,'restoreTenants']);
        Route::post('tenants/force-delete',[TenantController::class,'forceDeleteTenants']);
        Route::post('tenants/verify-tenant',[TenantController::class,'verifyTenant']);
        Route::post('tenants/resend-verification',[TenantController::class,'verifyTenantByEmail']);

        // send forget password mail
        Route::post('tenants/{id}/forget-password-mail', [TenantController::class, 'forgetPasswordMail']);

        Route::apiResource('tenants', TenantController::class)->only(['index', 'store', 'show', 'destroy']);
        /* ------------------------------------------------------------- */

        /* ------------------------ Plan ------------------------------ */
        Route::apiResource('plans', PlanController::class);
        Route::post('plans/restore/{id}', [PlanController::class, 'restore']);
        Route::delete('plans/force-delete/{id}', [PlanController::class, 'forceDelete']);
        Route::post('plans/bulk-delete', [PlanController::class, 'bulkDelete']);
        Route::post('plans/bulk-force-delete', [PlanController::class, 'bulkForceDelete']);
        Route::post('plans/bulk-restore', [PlanController::class, 'bulkRestore']);
        Route::post('plans/bulk-change-status', [PlanController::class, 'bulkChangeStatus']);
        Route::post('plans/toggle-status/{id}', [PlanController::class, 'toggleStatus']);
        /* ------------------------------------------------------------- */

        /* ------------------------ System Settings ------------------------------ */

        Route::post('general-setting', [SystemSettingsController::class,'setApplicationGeneralSetting']);
        Route::get('general-setting',[SystemSettingsController::class,'getApplicationGeneralSetting']);
        /* ------------------------------------------------------------- */

        /* ------------------------ System Settings ------------------------------ */
        Route::post('email-config', [SystemSettingsController::class,'setApplicationEmail']);
        Route::get('email-config',[SystemSettingsController::class,'getApplicationEmail']);
        /* ------------------------------------------------------------- */

        /* ------------------------ System payment config  ------------------------------ */
        Route::post('payment-config/stripe', [SystemSettingsController::class,'setStripePaymentConfig']);
        Route::get('payment-config/stripe',[SystemSettingsController::class,'getStripePaymentConfig']);
        /* ------------------------------------------------------------- */


        /* ------------------------ System Financial config  ------------------------------ */
        Route::post('financial-config/store', [SystemSettingsController::class,'storeFinancialConfig']);
        Route::get('financial-config/get',[SystemSettingsController::class,'getFinancialConfig']);
        /* ------------------------------------------------------------- */


        /* ------------------------ Activity Log  ------------------------------ */
        Route::apiResource('activity-log', ActivityLogController::class);
        /* ------------------------------------------------------------- */
    });

});
