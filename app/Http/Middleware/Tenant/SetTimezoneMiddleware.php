<?php

namespace App\Http\Middleware\Tenant;

use App\Services\V1\Tenant\Settings\TenantSettingsService;
use Closure;
use Illuminate\Http\Request;

class SetTimezoneMiddleware
{
    public function __construct(private TenantSettingsService $settingService)
    {
    }
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // get timezone from settings
        $settings = $this->settingService->getItem() ?? [];

        // set timezone
        if ($settings && array_key_exists('timezone', $settings) && $timezone = $settings['timezone'] ?? null) {
            date_default_timezone_set($timezone);
        }

        return $next($request);
    }
}
