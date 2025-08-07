<?php

namespace App\Services\V1\Tenant\Auth;

use App\Models\User;
use App\Services\V1\BaseService;
//use App\Services\V1\Mail\SystemEmailService;
use App\Traits\HandlePassportToken;
use App\Utils\GlobalConstant;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthService extends BaseService
{
    use HandlePassportToken;
    public function __construct(User $model)
    {
        $this->model = $model;
    }

    public function updateFirstLogin()
    {
        $this->model::where('email',Request('email'))->update([
            'is_first_login'=>0
        ]);
        return true;
    }

    /**
     * @param $data
     * @return array
     * @throws AuthenticationException
     */
    public function login($data): array
    {
        $credentials = collect($data)->except(['remember_me'])->toArray();
        $remember_me = collect($data)->only('remember_me');

        // as otp is not mandatory for login, so we need to remove it from credentials if it is null
        // as we may have existing otp in db
        if (array_key_exists('otp', $credentials) && $credentials['otp'] == null) {
            unset($credentials['otp']);
        }

//        if (!auth()->attempt([...$credentials,'status'=>GlobalConstant::STATUS_ACTIVE], $remember_me)) {
//            throw new AuthenticationException(trans('auth.failed'));
//        }

        $loginUser = $this->model::where(['email'=>$credentials['email'],'status'=>GlobalConstant::STATUS_ACTIVE])
            ->whereNot('user_type', User::CUSTOMER)->first();
        if($loginUser)
        {
            if($loginUser->user_type == User::ADMIN && request()->path() != 'api/v1/system/auth/register'
                && request()->path() != 'api/v1/system/register-with-sumo') {
                if ($loginUser->email_verified_at == null) {
                    throw new AuthenticationException('Your email is not verified. Please verify your email first.');
                }
            }
            if (array_key_exists('otp', $credentials) && $loginUser->otp == $credentials['otp']) {
                logger('login with otp');
                auth()->login($loginUser);
            } else {
                if (!Auth::attempt($credentials, $remember_me)) {
                    throw new AuthenticationException(trans('auth.failed'));
                }
            }

            // Generate token
            $token = $this->createOnlyToken(auth()->user(), $remember_me);

            $loginUser->otp = null;
            $loginUser->save();

            if($loginUser->user_type == User::ADMIN) {
                tenancy()->central(function ($tenant) {
                    $tenantUser = $tenant->user;
                    if (empty($loginUser->first_login)) {
                        $tenantUser->first_login = now();
                    }
                    $tenantUser->last_login = now();
                    $tenantUser->save();
                });
            }


            return $token;

        }

        throw new AuthenticationException(trans('auth.failed'));
    }

    /**
     * @return null
     * @throws \Exception
     */
    public function logout()
    {
        $user_id = auth()->id();
        $this->revokeAccessAndRefreshToken(auth()->user());

        // Dispatch job to other microservice
        $headers = [];

        if(request()->header('request-from') == 'landlord') {
            $headers = [
                'request-from' => 'landlord',
                'logout' => true,
            ];
        }
        return null;
    }

    /* -------------------------- Forget and reset password -------------------------- */

    /**
     * @param $data
     * @return null
     * @throws \Exception
     */
    public function sendResetPasswordLink($data)
    {
        try {
            $token = Str::random(64);

            // Store token
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $data['email']],
                [
                    'token'      => $token,
                    'created_at' => now()
                ]);

            $resetPasswordUser=User::where('email',$data['email'])->first();

            tenancy()->central(
                function ($tenant) use ($resetPasswordUser, $token, $data) {
                    // Send mail
                    $rest_password_link = 'https://' . $tenant->id . '.' . env('TENANT_APP_URL') . '/set-new-password/' . $token.'?email='.$resetPasswordUser->email;

//                    $mail = Setting::where('key', 'email')->first();
//                    if ($mail) //checking if table is not empty
//                    {
//                        $config = array(
//                            'transport' => $mail->value->mailer ?? '',
//                            'host' => $mail->value->host ?? '',
//                            'port' => $mail->value->port ?? '',
//                            'encryption' => $mail->value->encryption ?? '',
//                            'username' => $mail->value->user_name ?? '',
//                            'password' => $mail->value->password ?? '',
//                            'timeout' => null,
//                            'local_domain' => env('MAIL_EHLO_DOMAIN'),
//                        );
//                        \Config::set('mail.mailers.smtp', $config);
//                        \Config::set('mail.from', array('address' => $mail->value->from_address ?? '', 'name' => $mail->value->from_name ?? ''));
//                        \Config::set('mail.default', $mail->value->mailer ?? '');
//                    }
//
//                    logger('link',[$rest_password_link]);
//                    Mail::send('email.tenant.forgetPassword', ['rest_password_link' => $rest_password_link,'resetPasswordUser'=>$resetPasswordUser], function ($message) use ($data) {
//                        $message->to($data['email']);
//                        $message->subject('Password Recovery Email.');
//                    });
                }
            );

            return null;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $data
     * @return null
     * @throws \Throwable
     */
    public function resetPassword($data)
    {
        try {
            // Get the requested password reset
            $passwordReset = DB::table('password_reset_tokens')
                ->where([
                    'email' => $data['email'],
                    'token' => $data['token']
                ])
                ->first();

            // If password reset not found
            throw_if(!$passwordReset, new \Exception(trans('passwords.token'), 400));

            // Update user password
            User::where('email', $data['email'])->update(['password' => bcrypt($data['password'])]);

            // Delete password reset
            DB::table('password_reset_tokens')->where(['email' => $data['email']])->delete();

            return null;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $token
     * @return array
     * @throws AuthenticationException
     * @throws \Throwable
     */
    public function oneTimeMagicLogin($token): array
    {
        try {
            // Get the requested password reset
            $passwordReset = DB::table('password_reset_tokens')
                ->where('token', $token)
                ->first();

            // If password reset not found
            throw_if(!$passwordReset, new \Exception(trans('passwords.token'), 400));

            // Get user
            $user = User::where('email', $passwordReset->email)->first();

            // Login once
            if (!auth()->onceUsingId($user->id)) {
                throw new AuthenticationException(trans('auth.failed'));
            }

            // Generate access token for limited time
            $accessToken = $this->tokenForLimitedTime(auth()->user());

            return $accessToken;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Verify user email with id and token
     * 
     * @param int $id
     * @param string $token
     * @return bool
     * @throws \Exception
     */
    public function verifyEmail($id, $token): bool
    {
        try {
            tenancy()->central(
                function ($tenant) use ($id, $token) {
                    $user = User::find($id);

                    if (!$user) {
                        throw new \Exception('User not found.', 404);
                    } 
                    
                    if ($user->email_verified_at) {
                        throw new \Exception('Email already verified. Please login to continue.', 400);
                    } 
                    
                    if($user->verification_token != $token) {
                        throw new \Exception('Invalid verification token.', 400);
                    }

                    // Verify the email
                    $user->email_verified_at = now();
                    $user->verification_token = null;
                    $user->save();

                    // Initialize tenant context to update tenant user
                    if ($user->tenant) {
                        tenancy()->initialize($user->tenant);
                        
                        // Update the tenant user as well
                        $tenantUser = User::where('email', $user->email)->first();
                        if ($tenantUser) {
                            $tenantUser->email_verified_at = now();
                            $tenantUser->save();
                        }
                        
                        tenancy()->end();
                    }
                }
            );

            return true;
            
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Send email verification link to user
     * 
     * @param User $user
     * @return void
     * @throws \Exception
     */
    public function sendVerificationEmail(User $user): void
    {
        try {
            // Generate verification token if not exists
            if (!$user->verification_token) {
                $user->verification_token = Str::random(64);
                $user->save();
            }

            tenancy()->central(function ($tenant) use ($user) {
                // Create verification link
                $verificationLink = 'https://' . $tenant->id . '.' . env('TENANT_APP_URL') . '/verify-email/' . $user->id . '/' . $user->verification_token;

                $data = [
                    'user' => $user,
                    'verification_link' => $verificationLink,
                    'tenant' => $tenant,
                    'company_name' => $tenant->company_name ?? 'Your Company'
                ];

                // Send verification email
                Mail::to($user->email)->send(new \App\Mail\System\EmailVerification($data));
            });

        } catch (\Exception $e) {
            throw new \Exception('Failed to send verification email: ' . $e->getMessage());
        }
    }

    /**
     * Send verification email for newly registered user
     * 
     * @param User $user
     * @return void
     * @throws \Exception
     */
    public function sendVerificationEmailForNewUser(User $user): void
    {
        try {
            // Always generate a new verification token for new users
            $user->verification_token = Str::random(64);
            $user->save();

            $this->sendVerificationEmail($user);

        } catch (\Exception $e) {
            throw new \Exception('Failed to send verification email for new user: ' . $e->getMessage());
        }
    }
}
