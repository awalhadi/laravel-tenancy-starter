<?php

namespace App\Http\Controllers\Api\V1\Tenant\Tax;

use Illuminate\Http\Request;
use App\Services\V1\Tenant\Tax\TaxService;
use App\Models\User;
use App\Models\Tenant\Tax;
use App\Http\Resources\V1\Tenant\Tax\TaxResource;
use App\Http\Requests\V1\Tenant\Tax\TaxRequest;
use App\Http\Controllers\Traits\HasCrudActions;
use App\Http\Controllers\Controller;

class TaxController extends Controller
{
    use HasCrudActions;

    protected $taxService;

    public function __construct(TaxService $taxService)
    {
        $this->setupCrudConfig(
            model: new Tax(),
            modelTableName: 'taxes',
            userType:  User::TENANT_ADMIN,
            resourceClass: TaxResource::class,
            listResourceClass: TaxResource::class,
            permissionBaseName: "Tax",
            with: []
        );
        $this->taxService = $taxService;
    }

    // store
    public function store(TaxRequest $request)
    {
        $request->validated();
        $this->checkPermission('Create');
        $response = $this->taxService->updateOrCreate($request);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success($response->getMessage(), TaxResource::make($response->getData()));
    }

    // update
    public function update(TaxRequest $request, $id)
    {
        $request->validated();
        $this->checkPermission('Update');
        $response = $this->taxService->updateOrCreate($request, $id);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success($response->getMessage(), TaxResource::make($response->getData()));
    }
}
