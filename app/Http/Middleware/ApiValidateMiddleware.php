<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class ApiValidateMiddleware
{
    public function __construct()
    {
    }

    public function handle(Request $request, Closure $next)
    {
        //todo: Add your validation logic here

        return $next($request);
    }



}
