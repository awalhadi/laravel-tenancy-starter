<?php

namespace App\Http\Controllers\Api\V1\Tenant\Common;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Common\CityResource;
use App\Services\V1\Common\CityService;
use Illuminate\Http\Request;

class CityController extends Controller
{
    private $cities;
    public function __construct(private CityService $cityService)
    {
    }

    public function __invoke(Request $request)
    {
        // Access central data
       $this->cities = tenancy()->central(function ($tenant) use ($request) {
            return $this->cityService->getAll($request);
        });

        return response()->success(
            __('Cities list'),
            CityResource::collection($this->cities)
        );
    }
}
