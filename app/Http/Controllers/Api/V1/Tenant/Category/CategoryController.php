<?php

namespace App\Http\Controllers\Api\V1\Tenant\Category;

use Illuminate\Http\Request;
use App\Services\V1\Tenant\Category\CategoryService;
use App\Models\User;
use App\Models\Tenant\Category;
use App\Http\Resources\V1\Tenant\Category\CategoryResource;
use App\Http\Resources\V1\Tenant\Category\CategoryListResource;
use App\Http\Requests\V1\Tenant\Category\CategoryRequest;
use App\Http\Controllers\Traits\HasCrudActions;
use App\Http\Controllers\Controller;

class CategoryController extends Controller
{
    use HasCrudActions;

    protected $categoryService;

    public function __construct(CategoryService $categoryService)
    {
        $this->setupCrudConfig(
            model: new Category(),
            modelTableName: 'categories',
            userType:  User::TENANT_ADMIN,
            resourceClass: CategoryResource::class,
            listResourceClass: CategoryListResource::class,
            permissionBaseName: "Category",
            with: ['parent', 'children']
        );
        $this->categoryService = $categoryService;
    }

    // store
    public function store(CategoryRequest $request)
    {
        $request->validated();
        $this->checkPermission('Create');
        $response = $this->categoryService->updateOrCreate($request);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success($response->getMessage(), CategoryResource::make($response->getData()));
    }

    // show

    // update
    public function update(CategoryRequest $request, $id)
    {
        $request->validated();
        $this->checkPermission('Update');
        $response = $this->categoryService->updateOrCreate($request, $id);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success($response->getMessage(), CategoryResource::make($response->getData()));
    }

    // delete

    // force delete

    // toggle status

    // bulk delete

    // bulk force delete

    // bulk status change

    // restore

    // bulk restore
}
