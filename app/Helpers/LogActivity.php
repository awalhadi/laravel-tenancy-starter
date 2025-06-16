<?php

namespace App\Helpers;
use Request;
use App\Models\ActivityLog as LogActivityModel;
use App\Http\Resources\V1\System\ActivityLog\ActivityLogResource;


class LogActivity
{
    public static function addToLog($subject)
    {
    	$log = [];
    	$log['subject'] = $subject;
    	$log['url'] = Request::fullUrl();
    	$log['method'] = Request::method();
    	$log['ip'] = !empty($_SERVER['HTTP_CF_CONNECTING_IP']) ? $_SERVER['HTTP_CF_CONNECTING_IP']:Request::getClientIp();
    	$log['user_id'] = auth()->check() ? auth()->user()->id : null;
    	LogActivityModel::create($log);
    }

}
