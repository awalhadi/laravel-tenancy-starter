<?php

namespace App\Http\Controllers\Api\V1\Tenant\Common;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Common\StateResource;
use App\Services\V1\Common\StateService;
use Illuminate\Http\Request;

class StateController extends Controller
{
    private $states;
    public function __construct(private StateService $stateService)
    {
    }

    public function __invoke(Request $request)
    {
        // Access central data
        tenancy()->central(function ($tenant) use ($request) {
            $this->states = $this->stateService->allStateByCountry($request);
        });

        return response()->success(
            __('State list'),
            StateResource::collection($this->states)
        );
    }
}
