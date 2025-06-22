<?php

namespace App\Http\Controllers\Api\V1\Tenant\Roles;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Tenant\Role\RoleRequest;
use App\Http\Resources\V1\Tenant\Role\RoleResource;
use App\Services\V1\Tenant\Role\PermissionService;
use App\Services\V1\Tenant\Role\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class RolesController extends Controller
{
    public function __construct(
        private RoleService $roleService,
    )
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
            // PermissionResource::collection($permissionService->get())
            $permissionService->get()
        );
    }

    /* -------------------------- Roles -------------------------- */

    /**
     * @route /api/v1/roles
     * @method Get
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        // Check Permissions
        checkPermission('List Role');

        // Response
        return response()->success(
            __('All Roles'),
            RoleResource::collection($this->roleService->getRoles())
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

        // Store data
        $role = $this->roleService->storeOrUpdate($request->validated());

        return response()->success(
            __('Role created successfully'),
            new RoleResource($role),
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

        $role = $this->roleService->get($id, 'permissions');

        // If role is not found
        if (!$role) {
            return response()->error(__('Role not found'), [], Response::HTTP_NOT_FOUND);
        }

        // Response
        return response()->success(
            __('Role details'),
            new RoleResource($role)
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

        // Update data
        $role = $this->roleService->storeOrUpdate($request->validated(), $id);

        return response()->success(
            __('Role updated successfully'),
            new RoleResource($role),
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

        // Delete
        $this->roleService->delete($id);

        // Response
        return response()->success(__('Role deleted successfully'));
    }
}
