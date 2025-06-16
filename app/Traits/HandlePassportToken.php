<?php

namespace App\Traits;

use App\Models\User;
use Laravel\Passport\Bridge\RefreshTokenRepository;
use Laravel\Passport\Passport;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use GuzzleHttp\Promise\PromiseInterface;
//use Laravel\Passport\RefreshTokenRepository;

trait HandlePassportToken
{
    /**
     * @param $user
     * @param $remember_me
     * @return array
     * @desc Create a new personal access token for the user
     */
    protected function createOnlyToken(User $user, $remember_me = false): array
    {
        // Create token
        $tokenData = $user->createToken('Personal Access Token');
        $accessToken = $tokenData->accessToken;

        if ($remember_me) {
            // Update expire time
            $token = $tokenData->token;
            $token->expires_at = now()->addWeeks(1);
            $token->save();
        }

        $expiration = $tokenData->token->expires_at->diffInSeconds(now());

        return [
            'access_token' => $accessToken,
            'token_type'   => 'Bearer',
            'expires_in'   => $expiration
        ];
    }

    /**
     * @param $usernameOrEmail
     * @param $password
     * @param $scope
     * @return PromiseInterface|Response
     * @throws \Throwable
     */
    public function accessAndRefreshToken($usernameOrEmail, $password, $scope = '')
    {
        try {
            // If password grant client id
            throw_if(!config('passport.password_grant_client.id'), new \Exception());
            throw_if(!config('passport.password_grant_client.secret'), new \Exception());

            // Send api request
            $baseUrl = url('/');
            return Http::asForm()->post("{$baseUrl}/oauth/token", [
                'grant_type'    => 'password',
                'client_id'     => config('passport.password_grant_client.id'),
                'client_secret' => config('passport.password_grant_client.secret'),
                'username'      => $usernameOrEmail,
                'password'      => $password,
                'scope'         => $scope
            ]);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $refresh_token
     * @return Response
     * @throws \Throwable
     */
    public function refreshToken($refresh_token)
    {
        try {
            // If password grant client id
            throw_if(!config('passport.password_grant_client.id'), new \Exception());
            throw_if(!config('passport.password_grant_client.secret'), new \Exception());

            // Send api request
            $baseUrl = url('/');
            return Http::post("{$baseUrl}/oauth/token", [
                'refresh_token' => $refresh_token,
                'client_id'     => config('passport.password_grant_client.id'),
                'client_secret' => config('passport.password_grant_client.secret'),
                'grant_type'    => 'refresh_token'
            ]);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $user
     * @return bool
     * @throws \Exception
     */
    protected function revokeAccessAndRefreshToken($user): bool
    {
        try {
            $token = $user->token();

            /* --------------------------- revoke access token -------------------------- */
            $token->revoke();
            $token->delete();

            /* -------------------------- revoke refresh token -------------------------- */
            $refreshTokenRepository = app(RefreshTokenRepository::class);
            $refreshTokenRepository->revokeRefreshTokensByAccessTokenId($token->id);

            return true;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $user
     * @param $ttl
     * @return array
     */
    protected function tokenForLimitedTime($user, $ttl = 15)
    {
        // Set token expire time
        Passport::tokensExpireIn(now()->addMinutes($ttl));
        Passport::refreshTokensExpireIn(now()->addMinutes($ttl));
        Passport::personalAccessTokensExpireIn(now()->addMinutes($ttl));

        // Generate access token
        return $this->createOnlyToken($user);
    }

    function getProductServiceAccessToken()
    {
        // Check if the token is already cached
        if (Cache::has('product_service_access_token')) {
            return Cache::get('product_service_access_token');
        }

        // Request a new token if not cached
        $response = Http::post($this->productServiceUrl."/oauth/token", [
            'grant_type' => 'client_credentials',
            'client_id'     => config('passport.personal_access_client.id'),
            'client_secret' => config('passport.personal_access_client.secret'),
        ]);

        // Check if the response is successful
        if ($response->successful()) {
            $data = $response->json();

            // Check if 'access_token' exists in the response
            if (isset($data['access_token'])) {
                $accessToken = $data['access_token'];
                $expiresIn = $data['expires_in']; // Expiration time in seconds

                // Cache the token with expiration
                Cache::put('product_service_access_token', $accessToken, now()->addSeconds($expiresIn - 60));

                return $accessToken;
            } else {
                logger('Access token not found in the response');
                return false;
            }

        } else {
            logger('Failed to obtain access token: ' . $response->body());
            return false;
        }
    }
}
