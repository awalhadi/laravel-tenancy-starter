<?php

namespace App\Providers;

use App\Models\System\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class EmailServiceProvider extends ServiceProvider
{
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
        try {

            if (\Schema::hasTable('settings')){

                $mail = Setting::where('key','email')->first();
                if ($mail) //checking if table is not empty
                {
                    $config = array(
                        'transport'     => $mail->value->mailer??'',
                        'host'          => $mail->value->host??'',
                        'port'          => $mail->value->port??'',
                        'encryption'    => $mail->value->encryption??'',
                        'username'      => $mail->value->user_name??'',
                        'password'      => $mail->value->password??'',
                        'timeout'       => null,
                        'local_domain'  => env('MAIL_EHLO_DOMAIN'),
                    );


                    \Config::set('mail.mailers.smtp', $config);
                    \Config::set('mail.from', array('address' => $mail->value->from_address??'', 'name' => $mail->value->from_name??''));
                    \Config::set('mail.default', $mail->value->mailer??'');


                }
            }


        } catch (\Exception $exception) {
            Log::debug('Email service provider boot method config error: =>' . $exception->getMessage());
        }
    }
}
