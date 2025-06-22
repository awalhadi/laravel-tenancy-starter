<?php

namespace App\Http\Middleware\Tenant;

use Closure;
use Illuminate\Http\Request;
use App\Services\V1\Tenant\Settings\TenantSettingsService;

class SetEmailSettingsMiddleware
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
        // get EmailSettings from settings
        $mailSettings = $this->settingService->getEmailSettingsForMiddleware();

        if($mailSettings!=false)
        {
            $config = array(
                'transport'     => 'smtp',
                'host'       => $mailSettings->mailHost??'',
                'port'       => $mailSettings->mailPort??'',
                'encryption' => $mailSettings->type??'',
                'username'   => $mailSettings->username??'',
                'password'   => $mailSettings->password??'',
            );

            \Config::set('mail.mailers.smtp', $config);
            \Config::set('mail.from', array('address' => $mailSettings->mailFromAddress??'', 'name' => $mailSettings->name??''));
            \Config::set('mail.default', 'smtp');

        }

        return $next($request);
    }
}
