<?php

namespace App\Http\Controllers\Api\V1\System\Settings;

use App\Helpers\LogActivity;
use App\Http\Controllers\Controller;
use App\Services\V1\System\Settings\SystemSettings\SystemSettingsService;
use Illuminate\Http\Request;

class SystemSettingsController extends Controller
{
    public function __construct(SystemSettingsService $systemSettings)
    {
        $this->systemSettings = $systemSettings;
    }


    public function setApplicationGeneralSetting(Request $request)
    {
        // Check Permissions
        checkPermission('General Setting');

        $data = $request->validate([
            'title'                         => 'required',
            'banner'                        => 'nullable|image|mimes:jpeg,png,jpg,svg',
            'system_logo'                   => 'nullable|image|mimes:jpeg,png,jpg,svg',
            'short_logo'                    => 'nullable|image|mimes:jpeg,png,jpg,svg',
            'favicon'                       => 'nullable|image|mimes:jpeg,png,jpg,svg',

            'tagline'                       => 'nullable|string|max:250',
            'business_category'             => 'nullable|string|max:250',
            'description'                   => 'nullable|string|max:250',
            'address'                       => 'nullable|string|max:250',
            'operating_hours'               => 'nullable|string|max:250',
            'city'                          => 'nullable|string|max:40',
            'zip_code'                      => 'nullable|string|max:10',
            'phone'                         => 'nullable|string|max:25|regex:/^([0-9\s\-\+\(\)]*)$/',
            'email'                         => 'nullable|email|max:70',
            'enable_reservation'            => 'nullable|boolean',

        ]);

        logActivity('Set System Settings');

        $response = $this->systemSettings->addGeneralSetting($data);
        if ($response) {
            return response()->success(__('Settings Updated Successfully'), $response);
        } else {
            return response()->error(__('Unable to update settings. Please try again'));
        }
    }

    public function getApplicationGeneralSetting()
    {
        $response = $this->systemSettings->getItem('general_setting');
        if ($response) {
            return response()->success(__('Show General Setting'), $response);
        } else {
            return response()->success(__('Show General Setting'), []);
        }
    }

    public function setApplicationEmail(Request $request)
    {
        // Check Permissions
        checkPermission('Email Setting');

        $data = $request->validate([
            'user_name'     => 'required',
            'password'      => 'required',
            'port'          => 'required',
            'encryption'    => 'required',
            'mailer'        => 'required',
            'from_address'  => 'required',
            'from_name'     => 'required',
            'host'          => 'required',
        ]);

        logActivity('Set Email Settings');

        $response = $this->systemSettings->addEmailConfig($data);
        if ($response) {
            return response()->success('Email Config Add Successfully', $response);
        } else {
            return response()->error('Something is problem');
        }
    }

    public function getApplicationEmail()
    {
        $response = $this->systemSettings->getItem('email');
        if ($response) {
            return response()->success('Show Email', $response);
        }
    }

    public function setStripePaymentConfig(Request $request)
    {
        $data = $request->validate([
            'stripe_key'            => 'required',
            'stripe_secret'         => 'required',
            'stripe_webhook_url'    => 'required',
            'stripe_mode'           => 'nullable|string|max:250',
            'currency'              => 'nullable|string|max:250',
        ]);

        $response = $this->systemSettings->addStripePaymentConfig($data);
        if ($response) {
            return response()->success('Stripe Payment Config Add Successfully', $response);
        } else {
            return response()->error('Something is problem');
        }
    }

    public function getStripePaymentConfig()
    {
        $response = $this->systemSettings->getItem('stripe');
        if ($response) {
            return response()->success('Show Stripe Payment Config', $response);
        } else {
            return response()->success('Show Stripe Payment Config', []);
        }
    }
}
