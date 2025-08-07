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
    public function __construct(private AuthService $authService, private UserService $userService) {}

    public function updateFirstLogin(Request $request)
    {
        $response = $this->authService->updateFirstLogin();
        return response()->success('First Login Update Successfully', $response);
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
            'email' => 'required|email|exists:' . User::class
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

    /**
     * @route /api/v1/auth/process-email-verification
     * @param Request $request
     * @return JsonResponse
     * @desc Verify user email with id and token
     */
    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'id' => 'required|integer',
            'token' => 'required|string'
        ]);

        $id = $request->id;
        $token = $request->token;

        try {
            if ($this->authService->verifyEmail($id, $token)) {
                return response()->json([
                    'success' => true,
                    'message' => 'Email verified successfully'
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode() ?: 400);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid verification link'
        ], 400);
    }

    /**
     * @route /api/v1/auth/resend-verification-email
     * @return JsonResponse
     * @desc Resend email verification link
     */
    public function resend(): JsonResponse
    {
        $user = auth()->user();

        if ($user->email_verified_at) {
            return response()->json([
                'success' => false,
                'message' => 'Email already verified'
            ], 400);
        }

        $this->authService->sendVerificationEmail($user);

        return response()->json([
            'success' => true,
            'message' => 'Email verification link sent successfully'
        ]);
    }

    /**
     * @route /api/v1/auth/send-verification-email
     * @param Request $request
     * @return JsonResponse
     * @desc Send email verification link to specified email
     */
    public function sendVerificationEmail(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email|exists:users,email'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        if ($user->email_verified_at) {
            return response()->json([
                'success' => false,
                'message' => 'Email already verified'
            ], 400);
        }

        $this->authService->sendVerificationEmail($user);

        return response()->json([
            'success' => true,
            'message' => 'Email verification link sent successfully'
        ]);
    }
}
