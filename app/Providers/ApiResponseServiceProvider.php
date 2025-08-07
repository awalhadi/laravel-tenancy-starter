<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Response;
use App\Traits\Responses\ApiResponse;
use App\Services\V1\ServiceResponse;

class ApiResponseServiceProvider extends ServiceProvider
{
    use ApiResponse;
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
         // Response macro's
         Response::macro('success', function ($message, $data = [], $status_code = 200) {
            return $this->success($message, $data, $status_code);
        });

        Response::macro('error', function ($message, $data = [], $status_code = 400) {
            return $this->error($message, $data, $status_code);
        });
    }
}
