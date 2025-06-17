<?php

namespace App\Http\Controllers\Api\V1\System\Roles;

use App\Helpers\LogActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Services\V1\System\Role\RoleService;
use App\Http\Requests\V1\System\Role\RoleRequest;
use App\Services\V1\System\Role\PermissionService;
use App\Http\Resources\V1\System\Role\RoleResource;
use App\Http\Resources\V1\System\Role\PermissionResource;

class RolesController extends Controller
{
    public function __construct(private RoleService $roleService)
    {
    }

    /* -------------------------- Permissions -------------------------- */

    /**
     * @route /api/v1/get-permissions
     * @param PermissionService $permissionService
     * @return JsonResponse
     */
    public function getPermissions(PermissionService $permissionService): JsonResponse
    {
        return response()->success(
            __('All Permissions'),
            PermissionResource::collection($permissionService->getPermissions())
        );
    }

    public function getAllPermissions(PermissionService $permissionService)
    {
        return response()->success(
            __('All Permissions'),
            $permissionService->getAllPermissions()
        );
    }

    /* -------------------------- Roles -------------------------- */

    /**
     * @route /api/v1/roles
     * @method Get
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {

        // Check Permissions
        checkPermission('List Role');
        $searchKey=$request->searchKey;
        // Response
        return response()->success(
            __('All Roles'),
            RoleResource::collection($this->roleService->getAllRoles($searchKey))
        );
    }

    /**
     * @route /api/v1/roles
     * @method Post
     * @param RoleRequest $request
     * @return JsonResponse
     * @throws \Exception
     */
    public function store(RoleRequest $request): JsonResponse
    {
        // Check Permissions
        checkPermission('Add Role');

        logActivity('Add New Role');


        return response()->success(
            __('Role created successfully'),
            new RoleResource($this->roleService->storeOrUpdate($request->validated())),
            Response::HTTP_CREATED
        );
    }

    /**
     * @route /api/v1/roles/{id}
     * @method Get
     * @param $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        // Check Permissions
        checkPermission('Edit Role');

        // Response
        return response()->success(
            __('Role details'),
            new RoleResource($this->roleService->get($id, 'permissions'))
        );
    }

    /**
     * @route /api/v1/roles/{id}
     * @method Put
     * @param RoleRequest $request
     * @param $id
     * @return JsonResponse
     * @throws \Exception
     */
    public function update(RoleRequest $request, $id): JsonResponse
    {
        // Check Permissions
        checkPermission('Edit Role');

        logActivity('Update Role');

        return response()->success(
            __('Role updated successfully'),
            new RoleResource($this->roleService->storeOrUpdate($request->validated(), $id)),
            Response::HTTP_ACCEPTED
        );
    }

    /**
     * @route /api/v1/roles/{id}
     * @method Delete
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        // Check Permissions
        checkPermission('Delete Role');

        logActivity('Delete Role');

        // Delete
        $this->roleService->delete($id);

        // Response
        return response()->success(__('Role deleted successfully'));
    }
}
