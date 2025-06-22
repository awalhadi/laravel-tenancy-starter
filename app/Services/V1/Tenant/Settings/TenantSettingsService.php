<?php

namespace App\Services\V1\Tenant\Settings;

use App\Services\V1\BaseService;
use App\Models\System\Setting;
use App\Services\V1\Utils\FileUploadService;
use DB;

class TenantSettingsService extends BaseService
{
    public function __construct(Setting $model, FileUploadService $fileUploadService)
    {
        $this->model = $model;
        $this->fileUploadService = $fileUploadService;
    }

    public function getItem($key = null)
    {
        if(!$key) {
            $settings = $this->model::query()
                ->when(request()->settingKeys, function ($q) {
                    return $q->whereIn('key', explode(',', request()->settingKeys));
                })
                ->get();



            $values = [];

            if (count($settings) > 0) {
                foreach ($settings as $setting) {
                    $_value = (array) $setting?->value;
                    $values = [
                        ...$values,
                        ...$_value
                    ];
                }
            }
            return $values;
        }else{
            $settings = $this->model::where('key', $key)->first();
            if($settings) {
                return (array) $settings->value;
            }else{
                return [];
            }
        }

    }

    public function getEmailSettingsForMiddleware()
    {
        $emailSettings=$this->model::where('key','email-settings')->first();

        if($emailSettings)
        {
            $activeEmailDriver='';
            foreach($emailSettings->value as $key=>$email)
            {
                if($email->status==='active')
                {
                    $activeEmailDriver=$email;
                    break;
                }
            }
            return $activeEmailDriver;
        }



        return false;
    }

    public function setSettings($data)
    {
        // Extract the main key
        $mainKey = $data['settings-key'];
        unset($data['settings-key']);
//        logger("Settings key: ",[$mainKey]);

        // Get existing settings
        $settings = $this->model::where('key', $mainKey)->first();
        if ($settings) {
            $settings_value = $settings->value;
            $values = [];

            foreach ($data as $key => $value) {
                if (is_object($value) && is_file($value)) {

                    if(config('filesystems.default')=='s3') {
                        $path = 'tenant/' . tenant()->id . '/auth-service/' . Setting::SETTINGS_FILE_PATH;

                    }else{
                        $path = Setting::SETTINGS_FILE_PATH;
                    }

                    $uploaded_file_name = $this->fileUploadService->uploadFileWithName(
                        $value,
                        $path,
                        isset($settings_value?->$key) ? $path . '/' . $settings_value?->$key : '',
                        $key
                    );

                    $values[$key] = $uploaded_file_name;
                } else {
                    $values[$key] = $value;
                }
            }
            $response = tap($settings)->update([
                'key'   => $mainKey,
                'value' => array_merge((array)$settings->value, $values)
            ]);


        }
        else {
            $values = [];

            foreach ($data as $key => $value) {

                if (is_object($value) && is_file($value)) {
                    if(config('filesystems.default')=='s3') {
                        $path = 'tenant/'. tenant()->id . '/auth-service/' . Setting::SETTINGS_FILE_PATH;
                    }else{
                        $path = Setting::SETTINGS_FILE_PATH;
                    }
                    $uploaded_file_name = $this->fileUploadService->uploadFileWithName(
                        $value,
                        $path,
                        '',
                        $key
                    );

                    $values[$key] = $uploaded_file_name;
                } else {
                    $values[$key] = $value;
                }
            }
            $response = $this->model->create([
                'key'   => $mainKey,
                'value' => $values
            ]);
        }

        return (array) $response?->value;
    }

    public function setEmailSettings($request)
    {
        $emailSettings=$this->model::where('key','email-settings')->first();

        if($emailSettings)
        {
            $collection = collect($emailSettings->value);
            $collection->map(function ($item) use ($request,$emailSettings){
                if($item->mailDriver==$request['mailDriver'])
                {
                    $item->mailDriver=$request['mailDriver'];
                    $item->mailHost=$request['mailHost'];
                    $item->mailPort=$request['mailPort'];
                    $item->mailFromAddress=$request['mailFromAddress'];
                    $item->name=$request['name'];
                    $item->username=$request['username'];
                    $item->password=$request['password'];
                    $item->type=$request['type'];
                    $item->status='active';
                }else{
                    $item->status='inactive';
                }
                return $item;
            });

            $newItem=[];
            $checkCollection=$collection->where('mailDriver',$request['mailDriver'])->first();
            if(!$checkCollection)
            {
                $request['status']='active';
                $newItem=(object) $request;
            }

            if(!empty($newItem))
            {
                $emailSettings->update([
                    'value'=>[...$collection,$newItem]
                ]);
            }else{
                $emailSettings->update([
                    'value'=>$collection
                ]);
            }
        }else{
            $request['status']='active';
            $emailSettings=$this->model->create([
                'key'=>'email-settings',
                'value'=>[
                    $request
                ]
            ]);
        }

        return true;
    }

    public function getEmailSettings()
    {
        return $this->model::where('key','email-settings')->first();
    }
}
