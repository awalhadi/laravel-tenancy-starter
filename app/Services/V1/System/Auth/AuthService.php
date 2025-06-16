<?php

namespace App\Services\V1\System\Auth;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Utils\GlobalConstant;
use App\Models\System\Tenant;
use App\Services\V1\BaseService;
use Illuminate\Support\Facades\DB;
use App\Traits\HandlePassportToken;
use Illuminate\Support\Facades\Mail;
//use App\Services\V1\Mail\SystemEmailService;
use Illuminate\Auth\AuthenticationException;
use App\Services\V1\System\Tenant\TenantService;

class AuthService extends BaseService
{
    use HandlePassportToken;

    public function __construct(
        User $model,

    ) {
        $this->model = $model;
    }

    /**
     * @param $data
     * @return array
     * @throws \Exception
     */
    public function register($data, $create_tenant_from_system_admin = false)
    {
        try {
            // Assign user type and hash password
            $data['user_type'] = $this->model::TENANT_ADMIN;
            $data['password'] = bcrypt($data['password']);
            $data['verification_token'] = Str::random(64);

            try {
               DB::beginTransaction();

                // Store user
                $user = parent::storeOrUpdate($data);
                logger("user: ", [$data]);

                // remove the verification_token from $user object
                unset($user->verification_token);

               DB::commit();
            } catch (\Exception $e) {
                logger('Error: ', [$e->getMessage()]);
               DB::rollBack();
                throw $e;
            }

            // Handle tenant
            $tenantData = [
                'first_name'   => $data['first_name'],
                'last_name'    => $data['last_name'],
                'company_name' => $data['company_name'],
                'user'        => $user
            ];

            $this->handleTenant($tenantData);
            try {
                DB::beginTransaction();
                // Login to get access token
                if (!request()->routeIs('tenants.store')) {
                    auth()->login($user);
                    $response = $this->createOnlyToken(auth()->user());
                }

                //                Create tenant From System admin
//                if ($create_tenant_from_system_admin) {
//                    $systemEmailService = app(SystemEmailService::class);
//
//                    tenancy()->initialize($user->tenant);
//                    $systemEmailService->tenantEmailVerification($data);
//                    tenancy()->end();
//                }


                DB::commit();
            } catch (\Exception $e) {
                logger('Error 2nd: ', [$e->getMessage()]);
                DB::rollBack();
                throw $e;
            }

            if (!request()->routeIs('tenants.store')) {
                return $response;
            }

            return $user;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param array $data
     * @return mixed
     */
    private function handleTenant(array $data): Tenant
    {
        // Auto generate tenant
        $tenant_name = isset($data['company_name']) ?
            Str::slug($data['company_name'])
            : Str::slug($data['first_name'] . ' ' . $data['last_name']);
        // if tenant name is empty or preserved then generate random tenant name
        $preserved_domains = [
            'api',
            'account',
            'admin',
            'admin',
            'affiliate',
            'api',
            'archive',
            'assets',
            'asset',
            'billing',
            'blog',
            'careers',
            'cdn',
            'chat',
            'community',
            'dev',
            'demo',
            'docs',
            'download',
            'donate',
            'email',
            'events',
            'feedback',
            'legal',
            'mail',
            'management',
            'media',
            'mobile',
            'partner',
            'pop',
            'press',
            'products',
            'resources',
            'secure',
            'security',
            'services',
            'shop',
            'setting',
            'smtp',
            'stage',
            'status',
            'status',
            'static',
            'store',
            'survey',
            'support',
            'test',
            'training',
            'webmail',
            'www',
            "forum",
            "news",
            "wiki",
            "gallery",
            "mailinglist",
            "members",
            "partners",
            "portal",
            "help",
            "faq",
            "library",
            "helpdesk",
            'content',
        ];

        if (empty($tenant_name)) {
            $tenant_name = mt_rand();
        } elseif(in_array($tenant_name, $preserved_domains)) {
            $tenant_name .= mt_rand();
        } elseif(strlen($tenant_name) < 3) {
            $tenant_name .= mt_rand();
        }

        // Check the tenant is unique
        $tenantService = app(TenantService::class);
        while ($tenantService->getByTenantName($tenant_name)) {
            $tenant_name .= mt_rand();
        }

        // Create tenant & subdomain
        return $tenantService->storeTenantAndDomain($tenant_name, $data['company_name'], $data['user']);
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
        $loginUser = $this->model::where(['email' => $credentials['email'], 'status' => GlobalConstant::STATUS_ACTIVE])->first();

        //        if($loginUser)
        //        {
        //            if (!auth()->attempt($credentials, $remember_me)) {
        //                throw new AuthenticationException(trans('auth.failed'));
        //            }
        //
        //            return $this->createOnlyToken(auth()->user(), $remember_me);
        //        }

        if ($loginUser) {
            if (array_key_exists('otp', $credentials) && $loginUser->otp == $credentials['otp']) {
                auth()->login($loginUser);
            } else {
                if (!Auth::attempt($credentials, $remember_me)) {
                    throw new AuthenticationException(trans('auth.failed'));
                }
            }

            return $this->createOnlyToken(auth()->user(), $remember_me);
        }

        throw new AuthenticationException(trans('auth.failed'));
    }

    /**
     * @return null
     * @throws \Exception
     */
    public function logout()
    {
        $this->revokeAccessAndRefreshToken(auth()->user());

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
                ]
            );
            $resetPasswordUser = User::where('email', $data['email'])->with(['tenant'])->first();

            if ($resetPasswordUser->user_type == User::TENANT_ADMIN) {
                tenancy()->initialize($resetPasswordUser->tenant);
                DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => $data['email']],
                    [
                        'token'      => $token,
                        'created_at' => now()
                    ]
                );
                tenancy()->end();

            }
            // Send mail
            Mail::send('email.forgetPassword', ['token' => $token, 'resetPasswordUser' => $resetPasswordUser], function ($message) use ($data) {
                $message->to($data['email']);
                $message->subject('Reset Password');
            });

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
                throw new AuthenticationException();
            }

            // Generate access token for limited time
            return $this->tokenForLimitedTime(auth()->user());
        } catch (\Exception $e) {
            throw $e;
        }
    }

}
