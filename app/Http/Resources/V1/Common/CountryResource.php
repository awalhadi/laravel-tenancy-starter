<?php

namespace App\Http\Resources\V1\Common;

use Illuminate\Http\Resources\Json\JsonResource;

class CountryResource extends JsonResource
{

    public function toArray($request)
    {
        return[
            'id'        => $this['id'],
            'name'      => $this['name'],
            "slug"      => $this['slug'],
            "status"    => $this['status'],
            "phone_code"=> $this['phone_code'],
            "currency"  => $this['currency'],
            "currency_symbol" => $this['currency_symbol'],
            "iso3"      => $this['iso3'],
            "iso2"      => $this['iso2'],
            "latitude"  => $this['latitude'],
            "longitude" => $this['longitude'],
        ];
    }
}
