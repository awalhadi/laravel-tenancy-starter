<?php

namespace App\Services\V1\System\Settings\SystemSettings;

use App\Models\System\Setting;
use App\Services\V1\BaseService;
use App\Services\V1\Utils\FileUploadService;
use App\Utils\GlobalConstant;

class SystemSettingsService extends BaseService
{
    public function __construct(Setting $model, FileUploadService $fileUploadService)
    {
        $this->model = $model;
        $this->fileUploadService = $fileUploadService;
    }

    public function addGeneralSetting($data)
    {
        $get_general_setting = $this->model::where('key', 'general_setting')->first();

        if ($get_general_setting) {
            $title = $get_general_setting->value;

            // Banner Image
            if (isset($data['banner'])) {
                $this->fileUploadService->delete(Setting::BANNER_UPLOAD . '/' . $title->banner);
                $file_name = $this->fileUploadService->uploadFileWithName($data['banner'], Setting::BANNER_UPLOAD);
            }

            // System Logo
            if (isset($data['system_logo'])) {
                $this->fileUploadService->delete(Setting::SETTINGS_FILE_PATH . '/' . $title->system_logo);
                $system_logo_name = $this->fileUploadService->uploadFileWithName($data['system_logo'], Setting::SETTINGS_FILE_PATH);
            }

            // System Short Logo
            if (isset($data['short_logo'])) {
                $this->fileUploadService->delete(Setting::SETTINGS_FILE_PATH . '/' . $title->short_logo);
                $short_logo_name = $this->fileUploadService->uploadFileWithName($data['short_logo'], Setting::SETTINGS_FILE_PATH);
            }

            // Favicon
            if (isset($data['favicon'])) {
                $this->fileUploadService->delete(Setting::SETTINGS_FILE_PATH . '/' . $title->favicon);
                $favicon_name = $this->fileUploadService->uploadFileWithName($data['favicon'], Setting::SETTINGS_FILE_PATH);
            }

            $value = [
                'title'                 => $data['title'],
                'banner'                => $file_name ?? $title->banner,
                'banner_url'            => isset($file_name) ? env('APP_URL') . '/storage/' . Setting::BANNER_UPLOAD . '/' . $file_name : env('APP_URL') . '/storage/' . Setting::BANNER_UPLOAD . '/' . $title->banner,
                'system_logo'           => $system_logo_name ?? $title->system_logo,
                'system_logo_url'       => isset($system_logo_name) ? env('APP_URL') . '/storage/' . Setting::SETTINGS_FILE_PATH . '/' . $system_logo_name : env('APP_URL') . '/storage/' . Setting::SETTINGS_FILE_PATH . '/' . $title->system_logo,
                'short_logo'            => $short_logo_name ?? $title->short_logo,
                'short_logo_url'        => isset($short_logo_name) ? env('APP_URL') . '/storage/' . Setting::SETTINGS_FILE_PATH . '/' . $short_logo_name : env('APP_URL') . '/storage/' . Setting::SETTINGS_FILE_PATH . '/' . $title->short_logo,
                'favicon'               => $favicon_name ?? $title->favicon,
                'favicon_url'           => isset($favicon_name) ? env('APP_URL') . '/storage/' . Setting::SETTINGS_FILE_PATH . '/' . $favicon_name : env('APP_URL') . '/storage/' . Setting::SETTINGS_FILE_PATH . '/' . $title->favicon,

                'tagline'               => $data['tagline'] ?? $title->tagline ?? '',
                'business_category'     => $data['business_category'] ?? $title->business_category ?? '',
                'description'           => $data['description'] ?? $title->description ?? '',
                'address'               => $data['address'] ?? $title->address ?? '',
                'operating_hours'       => $data['operating_hours'] ?? $title->operating_hours ?? '',
                'city'                  => $data['city'] ?? $title->city ?? '',
                'zip_code'              => $data['zip_code'] ?? $title->zip_code ?? '',
                'phone'                 => $data['phone'] ?? $title->phone ?? '',
                'email'                 => $data['email'] ?? $title->email ?? '',
                'enable_reservation'    => $data['enable_reservation'] ?? $title->enable_reservation ?? '',


            ];

            $response = tap($get_general_setting)->update([
                'key'   => 'general_setting',
                'value' => $value,
            ]);
        } else {
            if (isset($data['banner'])) {
                $file_name = $this->fileUploadService->uploadFileWithName($data['banner'], Setting::BANNER_UPLOAD);
            }

            if (isset($data['system_logo'])) {
                $system_logo_name = $this->fileUploadService->uploadFileWithName($data['system_logo'], Setting::SETTINGS_FILE_PATH);
            }

            if (isset($data['short_logo'])) {
                $short_logo_name = $this->fileUploadService->uploadFileWithName($data['short_logo'], Setting::SETTINGS_FILE_PATH);
            }

            if (isset($data['favicon'])) {
                $favicon_name = $this->fileUploadService->uploadFileWithName($data['favicon'], Setting::SETTINGS_FILE_PATH);
            }

            $value = [
                'title'                             => $data['title'],
                'banner'                            => $file_name ?? '',
                'system_logo'                       => $system_logo_name ?? '',
                'short_logo'                        => $short_logo_name ?? '',
                'favicon'                           => $favicon_name ?? '',
                'banner_url'                        => isset($file_name) ? env('APP_URL') . '/storage/' . Setting::BANNER_UPLOAD . '/' . $file_name : '',
                'system_logo_url'                   => isset($system_logo_name) ? env('APP_URL') . '/storage/' . Setting::SETTINGS_FILE_PATH . '/' . $system_logo_name : '',
                'short_logo_url'                    => isset($short_logo_name) ? env('APP_URL') . '/storage/' . Setting::SETTINGS_FILE_PATH . '/' . $short_logo_name : '',
                'favicon_url'                       => isset($favicon_name) ? env('APP_URL') . '/storage/' . Setting::SETTINGS_FILE_PATH . '/' . $favicon_name : '',

                'tagline'                         => $data['tagline'] ?? '',
                'business_category'               => $data['business_category'] ?? '',
                'description'                     => $data['description'] ?? '',
                'address'                         => $data['address'] ?? '',
                'operating_hours'                 => $data['operating_hours'] ?? '',
                'city'                            => $data['city'] ?? '',
                'zip_code'                        => $data['zip_code'] ?? '',
                'phone'                           => $data['phone'] ?? '',
                'email'                           => $data['email'] ?? '',
                'enable_reservation'              => $data['enable_reservation'] ?? false,

            ];

            $response = $this->model->create([
                'key'   => 'general_setting',
                'value' => $value,
            ]);
        }
        return $response;
    }

    public function getItem($item)
    {
        $get_item = $this->model::where('key', $item)->first();
        if ($get_item) {
            $item = $get_item->value;
            return $item;
        } else {
            return false;
        }
    }

    public function addEmailConfig($data)
    {
        $get_email = $this->model::where('key', 'email')->first();

        if ($get_email) {
            $response = tap($get_email)->update([
                'key' => 'email',
                'value' => $data,
            ]);
        } else {
            $response = $this->model->create([
                'key' => 'email',
                'value' => $data,
            ]);
        }
        return $response;
    }

    public function addStripePaymentConfig(array $data)
    {
        $get_stripe = $this->model::where('key', 'stripe')->first();
        //stripe_mode
        $default_stripe_mode = env('APP_ENV') == 'production' ? GlobalConstant::PAYMENT_MODE_LIVE : GlobalConstant::PAYMENT_MODE_TEST;
        $data['stripe_mode'] = $data['stripe_mode'] ?? $default_stripe_mode;
        $data['currency'] = $data['currency'] ?? GlobalConstant::PAYMENT_CURRENCY_USD;

        $data['stripe_key'] = $data['stripe_key'] ?? '';
        $data['stripe_secret'] = $data['stripe_secret'] ?? '';
        $data['stripe_webhook_url'] = $data['stripe_webhook_url'] ?? '';

        if ($get_stripe) {
            $stripe = tap($get_stripe)->update([
                'key' => 'stripe',
                'value' => $data,
            ]);
        } else {
            $stripe = $this->model->create([
                'key' => 'stripe',
                'value' => $data,
            ]);
        }
        $response = $stripe->value;
        return $response;
    }

    public function addFinancialConfig($data)
    {
        $get_financial                   = $this->model::where('key', 'financial')->first();
        $data_to_save['tax_rate']        = (float) $data['tax_rate'] ?? 0;
        $data_to_save['tax_type']        = $data['tax_type'] ?? 'fixed';
        $data_to_save['system_fee']      = (float) $data['system_fee'] ?? 0;
        $data_to_save['system_fee_type'] = $data['system_fee_type'] ?? 'fixed';
        $data_to_save['currency']        = $data['currency'] ?? 'USD';

        if($get_financial){
            $response = tap($get_financial)->update([
                'key'   => 'financial',
                'value' => $data_to_save,
            ]);
        } else {
            $response = $this->model->create([
                'key'   => 'financial',
                'value' => $data_to_save,
            ]);
        }
        return $response->value;
    }
}
