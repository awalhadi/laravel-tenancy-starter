<?php

namespace App\Providers;


use Laravel\Passport\Passport;
use Illuminate\Support\ServiceProvider;
use App\Http\Exceptions\CustomApiExceptionHandler;
use Illuminate\Contracts\Debug\ExceptionHandler as ExceptionHandlerContract;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // register the custom api exception handler
        $this->app->singleton(ExceptionHandlerContract::class, CustomApiExceptionHandler::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::loadKeysFrom(storage_path());

    }
}
