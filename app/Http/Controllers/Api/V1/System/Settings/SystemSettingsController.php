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


    public function setApplicationTitle(Request $request)
    {
        // Check Permissions
        checkPermission('General Setting');

        $data = $request->validate([
            'title'                         => 'required',
            'banner'                        => 'nullable|image|mimes:jpeg,png,jpg,svg',
            'system_logo'                   => 'nullable|image|mimes:jpeg,png,jpg,svg',
            'short_logo'                    => 'nullable|image|mimes:jpeg,png,jpg,svg',
            'favicon'                       => 'nullable|image|mimes:jpeg,png,jpg,svg',
        ]);

        logActivity('Set System Settings');

        $response = $this->systemSettings->addTitle($data);
        if ($response) {
            return response()->success(__('Settings Updated Successfully'), $response);
        } else {
            return response()->error(__('Unable to update settings. Please try again'));
        }
    }

    public function getApplicationTitle()
    {
        $response = $this->systemSettings->getItem('title');
        if ($response) {
            return response()->success(__('Show Title'), $response);
        }else{
            return response()->success(__('Show Title'), []);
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





}
