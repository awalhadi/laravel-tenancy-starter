<?php

namespace App\Providers;

use Illuminate\Support\Facades\Response;
use Illuminate\Support\ServiceProvider;



class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Response macro's
        Response::macro('success', function ($message, $data = [], $status_code = 200) {
            return response()->json([
                'status'  => true,
                'message' => $message,
                'data'    => $data,
            ], $status_code);
        });

        Response::macro('error', function ($message, $data = [], $status_code = 400) {
            return response()->json([
                'status'  => false,
                'message' => $message,
                'data'    => $data,
            ], $status_code);
        });

    }
}
