<?php
namespace App\Http\Controllers\Traits;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\Model;
use Cviebrock\EloquentSluggable\Services\SlugService;
use App\Utils\GlobalConstant;
use App\Services\V1\BaseService;
use App\Models\User;

trait HasCrudActions
{
    protected $baseService;

    protected $userType = User::SYSTEM_USER;

    /**
     * The base name for permission checks (e.g., 'Plan', 'Product', 'User').
     * Used to construct permission strings like 'Delete Product'.
     * @var string
     */
    protected string $permissionBaseName = '';

    /**
     * The model's table name for validation 'exists' rules (e.g., 'plans', 'products', 'users').
     * @var string
     */
    protected string $modelTableName = '';

    /**
     * The Eloquent model class (e.g., App\Models\Plan::class).
     * @var Model
     */
    protected Model $model;


    /**
     * the API Resource for single item responses (e.g., 'App\Http\Resources\PlanResource::class').
     * This is optional and can be null if no resource is needed.
     * @var string|null
     */
    protected ?string $resourceClass = null;
    protected ?string $listResourceClass = null;
    protected array $with = [];

    protected function setupCrudConfig(
        Model $model,
        string $modelTableName,
        ?string $userType = User::SYSTEM_USER,
        ?string $listResourceClass = null,
        ?string $resourceClass = null,
        ?string $permissionBaseName,
        array $with = []
    ){
        $baseClassName = class_basename($model);
        $this->baseService        = new BaseService($model);
        $this->modelTableName     = $modelTableName;
        $this->model              = $model;
        $this->modelName          = $baseClassName;
        $this->resourceClass      = $resourceClass;
        $this->listResourceClass  = $listResourceClass ? $listResourceClass : $resourceClass;
        $this->userType           = $userType;
        $this->permissionBaseName = $permissionBaseName ? $permissionBaseName : $baseClassName;
        $this->with               = $with;
    }

    protected function checkPermission(string $action)
    {
        if(Auth::check() && Auth::user()->user_type === $this->userType){
            checkPermission("{$action} {$this->permissionBaseName}");
        }
    }

    public function index(Request $request): JsonResponse
    {
        // Check Permissions
        $this->checkPermission('List');

        $pageData = $this->baseService->getPaginateData($this->with);

        return response()->success(
            __("{$this->modelName} lists"),
            $this->listResourceClass::collection($pageData)->response()->getData()
        );
    }

    public function show(int|string $id): JsonResponse
    {
        $this->checkPermission('Show');
        $data = $this->baseService->get($id, $this->with);

        return response()->success(
            __("{$this->modelName} fetched successfully"),
            $data ? $this->resourceClass::make($data) : null
        );
    }

    public function destroy(int|string $id): JsonResponse
    {
        try{
            // Check Permissions
           $this->checkPermission('Delete');
           $this->baseService->delete($id);
           return response()->success(__("{$this->modelName} deleted successfully"));
        }catch(\Exception $e){
            return response()->error($e->getMessage());
        }
    }

    // force delete plan
    public function forceDelete($id): JsonResponse
    {
        try{
            // Check Permissions
            $this->checkPermission('Force Delete');
            $this->baseService->forceDelete($id);
            return response()->success(__("{$this->modelName} force deleted successfully"));
        }catch(\Exception $e){
            return response()->error($e->getMessage());
        }
    }

    // restore plan
    public function restore($id): JsonResponse
    {
        $this->checkPermission('Restore');
        $this->baseService->restore($id);
        return response()->success(__("{$this->modelName} restored successfully"));
    }

    //bulk delete plan
    public function bulkDelete(Request $request): JsonResponse
    {
        // Check Permissions
        $this->checkPermission('Bulk Delete');

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:' . $this->modelTableName . ',id'
        ]);

        $response = $this->baseService->bulkDelete($request->ids);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success(__("{$this->modelName} bulk deleted successfully"));
    }

    public function bulkForceDelete(Request $request): JsonResponse
    {
        // Check Permissions
        $this->checkPermission('Bulk Force Delete');

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:' . $this->modelTableName . ',id'
        ]);

        $response = $this->baseService->bulkForceDelete($request->ids);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success(__("{$this->modelName} bulk force deleted successfully"));
    }

    public function bulkRestore(Request $request): JsonResponse
    {
        // Check Permissions
        $this->checkPermission('Bulk Restore');

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:' . $this->modelTableName . ',id'
        ]);

        $response = $this->baseService->bulkRestore($request->ids);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success(__("{$this->modelName} bulk restored successfully"));
    }

    public function toggleStatus(int|string $id): JsonResponse
    {
        // Check Permissions
        $this->checkPermission('Toggle Status');

        $response = $this->baseService->toggleStatus($id);

        if (!$response->isSuccessful()) {
            return response()->error($response->getMessage());
        }

        if($this->resourceClass){
            return response()->success(
                $response->getMessage(),
                $this->resourceClass::make($response->getData())
            );
        }
        return response()->success($response->getMessage());
    }

    public function bulkChangeStatus(Request $request): JsonResponse
    {
        // Check Permissions
        $this->checkPermission('Bulk Change Status');

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:' . $this->modelTableName . ',id',
            'status' => 'required|string|in:' . GlobalConstant::STATUS_ACTIVE . ',' . GlobalConstant::STATUS_INACTIVE,
        ]);

        $response = $this->baseService->bulkActionStatus($request->ids, $request->status);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success(__("{$this->modelName} bulk status changed successfully"));
    }

    // generate unique slug
    public function getSlugForModel(Request $request): JsonResponse
    {
        $request->validate([
            'slug_name' => 'required|string|min:1|max:255',
        ]);
        $slug = SlugService::createSlug($this->model, 'slug', $request->slug_name);
        return response()->success('Slug generated successfully', [
            'slug' => $slug,
        ]);
    }
}
