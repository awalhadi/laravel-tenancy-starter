<?php

namespace App\Http\Controllers\Api\V1\Tenant\Auth;

//use App\Http\Requests\V1\Tenant\Auth\EmailVerificationRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Services\V1\Tenant\Auth\AuthService;
use App\Services\V1\Tenant\User\UserService;
use Illuminate\Auth\AuthenticationException;
use App\Http\Requests\V1\Tenant\Auth\LoginRequest;
use App\Http\Resources\V1\Tenant\User\UserResource;
use App\Http\Requests\V1\Tenant\Auth\ResetPasswordRequest;
use App\Http\Resources\V1\Tenant\Auth\AccessTokenResource;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService, private UserService $userService)
    {
    }

    public function updateFirstLogin(Request $request){
        $response=$this->authService->updateFirstLogin();
        return response()->success('First Login Update Successfully',$response);
    }

    /**
     * @route /api/v1/auth/login
     * @param LoginRequest $request
     * @return mixed
     * @throws \Illuminate\Auth\AuthenticationException
     */
    public function login(LoginRequest $request): JsonResponse
    {
      
        $response = $this->authService->login($request->validated());

        $this->userService->updateOtp(reset: true);

        return response()->success(
            __('Login successfully'),
            new AccessTokenResource($response)
        );
    }


    /**
     * @route /api/v1/auth/auth-user
     * @return JsonResponse
     * @desc Authenticated user
     */
    public function authUser(): JsonResponse
    {
        // update last visit
        $this->userService->updateLastVisit();

        return response()->success(
            __('Logged in user details'),
            new UserResource(app(UserService::class)->get(auth()->id(), 'permissions'))
        );
    }

    /**
     * @route /api/v1/auth/logout
     * @return JsonResponse
     */
    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return response()->success(__('Logged out successfully'));
    }

    /* -------------------------- Forget and reset password -------------------------- */

    /**
     * @route /api/v1/auth/send-reset-password-link
     * @param Request $request
     * @return JsonResponse
     * @throws \Exception
     * @desc Forget and reset password
     */
    public function sendResetPasswordLink(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email|exists:'.User::class
        ]);

        $this->authService->sendResetPasswordLink($data);
        return response()->success(trans('passwords.sent'));
    }

    /**
     * @route /api/v1/auth/reset-password
     * @param ResetPasswordRequest $request
     * @return JsonResponse
     * @throws \Exception
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->authService->resetPassword($request->validated());
        return response()->success(trans('passwords.reset'));
    }

    /**
     * @route /api/v1/auth/onetime-magic-login
     * @param Request $request
     * @return JsonResponse
     * @throws AuthenticationException
     */
    public function oneTimeMagicLogin(Request $request): JsonResponse
    {
        $request->validate([
            'token' => 'required'
        ]);

        return response()->success(
            __('One time magic login'),
            new AccessTokenResource($this->authService->oneTimeMagicLogin($request->token))
        );
    }

    public function verify(Request $request)
    {
        $id = $request->id;
        $token = $request->token;

        if (!$id || !$token) {
            return response()->error('Invalid verification link', [], 400);
        }
        if ($this->authService->verifyEmail($id, $token)) {
            return response()->success('Email verified successfully');
        } else {
            return response()->error('Invalid verification link');
        }
    }

    public function resend()
    {
        $user = auth()->user();

//        dd($user);
//        if ($user->hasVerifiedEmail()) {
//            return response()->error('Email already verified');
//        }
//        $user->sendEmailVerificationNotification();
//        return response()->success('Email verification link sent');
    }
}
