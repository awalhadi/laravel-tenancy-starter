<?php

namespace App\Http\Resources\V1\System\Auth;

use Illuminate\Http\Resources\Json\JsonResource;

class AccessWithRefreshTokenResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        // $this['token_type'];
        return parent::toArray($request);
    }
}
