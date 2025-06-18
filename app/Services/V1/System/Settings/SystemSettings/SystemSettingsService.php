<?php

namespace App\Services\V1\System\Settings\SystemSettings;

use App\Models\System\Setting;
use App\Services\V1\BaseService;
use App\Services\V1\Utils\FileUploadService;

class SystemSettingsService extends BaseService
{
    public function __construct(Setting $model, FileUploadService $fileUploadService)
    {
        $this->model = $model;
        $this->fileUploadService = $fileUploadService;
    }

    public function addTitle($data)
    {
        $get_title = $this->model::where('key', 'title')->first();

        if ($get_title) {
            $title = $get_title->value;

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

            ];

            $response = tap($get_title)->update([
                'key'   => 'title',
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

            ];

            $response = $this->model->create([
                'key'   => 'title',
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
}
