<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckForDisabledMode
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (tenant('is_disabled')) {
            // return 403 status code with error message
            return response()->error('Tenant is disabled', [], 403);
        }

        return $next($request);
    }
}
