<?php

use App\Helpers\LogActivity;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Str;
use Illuminate\Http\Response;
use App\Models\System\Setting;
use Illuminate\Support\Facades\Log;

if (!function_exists('date_range_dates')) {

    function date_range_dates($start, $end): array
    {
        $dates = [];
        $startDate = Carbon::createFromFormat('Y-m-d', $start);
        $endDate = Carbon::createFromFormat('Y-m-d', $end);
        $dateRange = CarbonPeriod::create($startDate, $endDate);

        foreach ($dateRange as $date) {
            array_push($dates, Carbon::parse($date)->format('Y-m-d'));
        }
        return $dates;
    }
}

if (!function_exists('make2decimal')) {

    function make2decimal($number)
    {
        return number_format((float)$number, 2, '.', '');
    }
}

if (!function_exists('getDefaultImage')) {
    function getDefaultImage($type = 'user_circle')
    {
        if ($type == 'user_circle') {
            return url()->to('/') .'/assets/images/default/user_circle.png';
        } elseif ($type == 'user_square') {
            return url()->to('/') .'/assets/images/default/user_square.png';
        }elseif($type=='full-logo'){
            return url()->to('/') .'/assets/images/default/full_logo.png';
        }elseif($type=='favicon'){
            return url()->to('/') .'/assets/images/default/logo-mini.png';
        }else {
            return url()->to('/') .'/assets/images/default/default.png';
        }
    }
}

if (!function_exists('getStorageFile')) {

    function getStorageFile($path, $name)
    {
        if(config('filesystems.default')=='s3')
        {
            return \Storage::disk('s3')->url($path . '/' . $name);
        }
        return asset('/storage/' . $path . '/' . $name);
    }
}

if (!function_exists('getTenantStorageFile')) {

    function getTenantStorageFile(string $path, string $name)
    {
        if(config('filesystems.default')=='s3')
        {
            $path = 'tenant/'. tenant()->id . '/' . $path;
            return \Storage::disk('s3')->url($path . '/' . $name);
        }
        return asset($path . '/' . $name);
    }
}

if (!function_exists('getSharedFileForTenant')) {
    function getSharedFileForTenant(string $path, string $name)
    {
        if(config('filesystems.default')=='s3')
        {
            return \Storage::disk('s3')->url($path . '/' . $name);
        }
        return url()->to('/'). '/storage/' . $path . '/' . $name;
    }
}

if (!function_exists('log_error')) {

    function log_error(\Exception $e)
    {
        Log::error($e->getMessage());
    }
}

if (!function_exists('generateSlug')) {

    function generateSlug($value)
    {
        try {
            return preg_replace('/\s+/u', '-', trim(strtolower($value)));
        } catch (\Exception $e) {
            return '';
        }
    }
}

if (!function_exists('ic_config')) {

    function ic_config($key)
    {
        return config('ic_config.' . $key);
    }
}

if (!function_exists('strs_contain')) {
    function strs_contain($haystacks, $needle)
    {
        $haystacks = (array)$haystacks;

        foreach ($haystacks as $haystack) {
            if (is_array($haystack)) {
                return strs_contain($haystack, $needle);
            } elseif (Str::contains(strtolower($haystack), strtolower($needle))) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('checkPermission')) {
    function checkPermission(string|array $permissions)
    {
        $userPermissions = auth()->user()->permissions->pluck('name')->toArray();
        $hasPermission = is_array($permissions)
            ? !empty(array_intersect($permissions, $userPermissions))
            : in_array($permissions, $userPermissions);

        abort_if(!$hasPermission, Response::HTTP_FORBIDDEN, "User does not have the right permissions.");
    }
//    function checkPermission(string|array $permissions)
//    {
//        dd([$permissions, auth()->user()->can($permissions)]);
//
//        abort_if(!auth()->user()->can($permissions), Response::HTTP_FORBIDDEN, "User does not have the right permissions.");
//    }
}

if (!function_exists('checkPermissionBool')) {
    function checkPermissionBool(string $permissions)
    {
        return auth()->user()->can($permissions);
    }
}

if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $precision = 2)
    {
        if ($bytes == 0){
            return '0 B';
        }
        $base = log($bytes, 1024);
        $suffixes = array('', 'KB', 'MB', 'GB', 'TB');

        return round(pow(1024, $base - floor($base)), $precision) . ' ' . $suffixes[floor($base)];
    }
}

if (!function_exists('usesInMb')) {
    function usesInMb($bytes, $precision = 2)
    {
        if ($bytes == 0) {
            return '0';
        }

        // Convert bytes to megabytes
        $megabytes = $bytes / 1024 / 1024;

        // Return the result rounded to the specified precision
        return round($megabytes, $precision);
    }
}

if (!function_exists('convertGbToBytes')) {
    function convertGbToBytes($gb) // Only number
    {
        return round($gb * 1024 * 1024 * 1024);
    }
}

if (!function_exists('convertBytesToGb')) {
    function convertBytesToGb($bytes) // Only number
    {
        return round($bytes / 1024 / 1024 / 1024);
    }
}

// CSC - Country, State, City
if (!function_exists('convertCSCName')) {
    function convertCSCName($value)
    {
        if($value)
        {
           $csc_name=(explode("zzz",$value));
           if(isset($csc_name[1]))
           {
                return $csc_name[1];
           }
        }
        return $value;
    }
}

if (!function_exists('getAvailableWidgets')) {
    function getAvailableWidgets()
    {
        $widgets = [];
        foreach (ic_config('dashboard.available_dashboard_widgets') as $widget) {

            if (in_array($widget, ic_config('dashboard.tenant_dashboard_widgets'))){
                $widgets[] = $widget;
            }
        }
        return $widgets;
    }
}

if (!function_exists('getAvailableSections')) {
    function getAvailableSections()
    {
        $sections = [];
        foreach (ic_config('dashboard.available_dashboard_sections') as $section) {

            if (in_array($section, ic_config('dashboard.tenant_dashboard_sections'))){
                $sections[] = $section;
            }
        }
        return $sections;
    }
}

if (!function_exists('checkToSendEmail')) {
    function checkToSendEmail($getKey)
    {

        $emailNotificationSettings=Setting::where('key','email-settings-notification')->first();
        if($emailNotificationSettings)
        {
            if(property_exists($emailNotificationSettings->value,$getKey) && $emailNotificationSettings->value->{$getKey}===true)
            {
                return true;
            }


            return false;

        }
        return false;
    }
}

//if (!function_exists('getStorageUsage')) {
//
//    function getStorageUsage($tenant_id)
//    {
//        $total_usage = 0;
//        $tenant = app(\App\Services\V1\System\Tenant\TenantService::class)->getWithTrashed($tenant_id);
//
//        if ($tenant) {
//            \Stancl\Tenancy\Facades\Tenancy::initialize($tenant);
//            $total_usage = app(\App\Services\V1\Tenant\StorageUses\StorageUsesService::class)->getFirst();
//
//            return [
//                'total_uses' => formatBytes($total_usage->total_uses),
//                'total_mb' => usesInMb($total_usage->total_uses),
//                'limit' => $total_usage->limit,
//                'percentage' => $total_usage->percentage,
//            ];
//            \Stancl\Tenancy\Facades\Tenancy::end();
//        }
//        return $total_usage;
//    }
//}

if (!function_exists('logActivity')) {

    function logActivity($activity)
    {
        // get request header Request_from

        $is_from_landlord = request()->header('request-from') == 'landlord' ? true : false;

        if((!$is_from_landlord && optional(tenant())) || !tenant()) {
            LogActivity::addToLog($activity);
        }
    }
}

if (!function_exists('encryptApiKey')) {

    function encryptApiKey()
    {
        $mainKey = 951753; // Base data value

        // Generate a 3-digit random number
        $randomNumber1 = random_int(100, 999);

        // Get the current timestamp in milliseconds
        $timestamp = round(microtime(true) * 1000) + 1000000000000;

        // Generate a 10-digit random number
        $randomNumber2 = random_int(1000000000, 9999999999);

        // Construct the encrypted API key
        $encryptedApiKey = $randomNumber1 . $timestamp . $randomNumber2 . ($mainKey - $randomNumber1);

        return $encryptedApiKey;
    }

}
