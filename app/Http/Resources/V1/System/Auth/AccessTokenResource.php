<?php

namespace App\Http\Resources\V1\System\Auth;

use App\Http\Resources\V1\System\User\UserResource;
use App\Models\User;
use App\Services\V1\Tenant\Auth\AuthService;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AccessTokenResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {

        $data = [
            'access_token' => $this['access_token'],
            'token_type'   => $this['token_type'],
            'expires_in'   => $this['expires_in'],
            'user'         => new UserResource(auth()->user())
        ];
       
        if(auth()->user()->user_type === User::TENANT_ADMIN && auth()->user()->tenant->id) {
            $data['redirect_to'] = 'http://'.auth()->user()->tenant->id.'.'.env('TENANT_APP_URL');

            //initialize tenant
            $tenant = auth()->user()->tenant;
            tenancy()->initialize($tenant);

            $auth_service = new AuthService(new User());
            $response = $auth_service->login([
                'email'    => request()->email,
                'password' => request()->password,
                'otp' => request()->otp
            ]);

//            $oauth_access_tokens = DB::table('oauth_access_tokens')->where('user_id', auth()->id())->get()->map(fn($token) => (array) $token)->toArray();
//            ShareOauthAccessTokensJob::dispatch([
//                'tenant_id'           => tenant('id'),
//                'user_id'             => auth()->id(),
//                'oauth_access_tokens' => $oauth_access_tokens
//            ]);

            $user = new \App\Http\Resources\V1\Tenant\Auth\AccessTokenResource($response);
            //encode 3 times
            //we need to decode 3 times in tenant app
            $data['tenant_token'] = base64_encode(base64_encode(base64_encode(json_encode($user))));
            tenancy()->end();
        }

        return $data;
    }
}
