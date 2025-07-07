<?php

namespace App\Http\Controllers\Api\V1\System\Auth;

use App\Models\User;
use App\Helpers\LogActivity;
use App\Mail\System\OtpMail;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use App\Services\V1\System\Auth\AuthService;
use App\Services\V1\System\User\UserService;
use Illuminate\Auth\AuthenticationException;
use App\Http\Requests\V1\System\Auth\LoginRequest;
use App\Http\Resources\V1\System\User\UserResource;
use App\Http\Requests\V1\System\Auth\RegisterRequest;
use App\Http\Requests\V1\System\Auth\CheckEmailRequest;
use App\Http\Requests\V1\System\Auth\ResetPasswordRequest;
use App\Http\Resources\V1\System\Auth\AccessTokenResource;
use App\Http\Resources\V1\System\Auth\AccessWithRefreshTokenResource;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService, private UserService $userService, private VerifyTokenService $tokenService)
    {
    }

    /**
     * @route /api/v1/auth/register
     * @param RegisterRequest $request
     * @return JsonResponse
     * @throws \Exception
     */
    public function register(RegisterRequest $request): JsonResponse
    {

        $response = $this->authService->register($request->validated());
        try {
                $response = $this->authService->register($request->validated());

                return response()->success(
                    __('User registered successfully'),
                    new AccessTokenResource($response),
                    Response::HTTP_CREATED
                );
            } catch (\Exception $e) {
                // Log the error (optional)
                logger('Registration failed:', [$e->getMessage()]);

                return response()->error(
                    __('Something went wrong.'),
                    ['exception' => $e->getMessage()],
                    Response::HTTP_INTERNAL_SERVER_ERROR
                );
            }








        return response()->success(
            __('User registered successfully'),
            new AccessTokenResource($response),
            Response::HTTP_CREATED
        );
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
        //todo: check setting foe 2 step verification and send otp if enabled

        // reset otp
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
//
//    /**
//     * @route /api/v1/auth/login-with-refresh-token
//     * @param LoginRequest $request
//     * @return JsonResponse
//     * @throws \Exception
//     * @desc get both access_token and refresh_token
//     */
//    public function loginWithRefreshToken(LoginRequest $request): JsonResponse
//    {
//        $data = $request->validated();
//        $response = $this->authService->accessAndRefreshToken($data['email'], $data['password']);
//
//        // If response failed
//        if (!$response->ok()) {
//            return response()->error(
//                $response->object()->error_description ?? __('Unauthorized'),
//                [],
//                401
//            );
//        }
//
//        return response()->success(
//            __('Login successfully'),
//            new AccessWithRefreshTokenResource($response->json())
//        );
//    }
//
//    /**
//     * @route /api/v1/auth/refresh-token
//     * @param Request $request
//     * @return JsonResponse
//     * @throws \Exception
//     * @desc it returns refresh and access_token
//     */
//    public function refreshToken(Request $request): JsonResponse
//    {
//        $data = $request->validate([
//            'refresh_token' => 'required'
//        ]);
//
//        $response = $this->authService->refreshToken($data['refresh_token']);
//
//        // if response failed
//        if (!$response->ok()) {
//            return response()->error(
//                $response->object()->error_description ?? __('Unauthorized'),
//                [],
//                401
//            );
//        }
//
//        return response()->success(
//            __('Refresh token'),
//            new AccessWithRefreshTokenResource($response->json())
//        );
//    }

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
        ],[
            'email.exists' => 'The email address is not registered with us.'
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


    public function checkEmail(CheckEmailRequest $request)
    {
        return response()->success(('Email Validation Success'));
    }


    public function getVerifyToken(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|unique:users,email',
        ]);

        $data['token'] = Str::random(64);

        $response = $this->tokenService->createOrUpdateToken($data);

        return response()->success(
            __('Process token'),
            $response
        );
    }

}
