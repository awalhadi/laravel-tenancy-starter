<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FormatJsonResponse
{
    public function handle(Request $request, Closure $next)
    {
        if($request->path() != 'log-viewer') {
            $response = $next($request);

            // Only format successful responses
            if ($response instanceof JsonResponse && $response->status() >= 200 && $response->status() < 300) {
                $original = $response->getData(true);

                $wrapped = [
                    'status' => true,
                    'message' => $original['message'] ?? 'OK',
                    'data' => $original['data'] ?? $original,
                ];

                $response->setData($wrapped);
            }

            return $response;
        }else{
            // If the request is for log-viewer, just pass it through without formatting
            return $next($request);
        }
    }
}
