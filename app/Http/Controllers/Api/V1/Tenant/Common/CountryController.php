<?php

namespace App\Http\Controllers\Api\V1\Tenant\Common;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Common\CountryResource;
use App\Services\V1\Common\CountryService;
use Illuminate\Http\Request;

class CountryController extends Controller
{
    private $countries;
    public function __construct(private CountryService $countryService)
    {
    }

    public function __invoke()
    {
        // Access central data
        tenancy()->central(function ($tenant){
            $this->countries = $this->countryService->allCountry();
        });

        return response()->success(
            __('Country list'),
            CountryResource::collection($this->countries)
        );
    }
}
