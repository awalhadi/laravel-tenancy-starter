<?php

namespace App\Http\Controllers\Api\V1\Tenant\User;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Services\V1\Tenant\User\UserService;
use App\Http\Requests\V1\Tenant\User\UserRequest;
use App\Http\Resources\V1\Tenant\User\UserResource;

class UserController extends Controller
{
    public function __construct(private UserService $userService)
    {
    }

    /**
     * @route /api/v1/users
     * @method Get
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Check Permissions
        checkPermission('List User');

        // Response
        return response()->success(
            __('Users list'),
            UserResource::collection($this->userService->getPaginateData('roles'))->response()->getData()
        );
    }

    /**
     * @route /api/v1/users/all
     * @method Get
     * @return JsonResponse
     */
    public function all(): JsonResponse
    {
        // Check Permissions
        checkPermission('List User');

        // Response
        return response()->success(
            ('All users'),
            UserResource::collection($this->userService->getActiveData())
        );
    }

    /**
     * @route /api/v1/users
     * @method Post
     * @param UserRequest $request
     * @return JsonResponse
     */
    public function store(UserRequest $request): JsonResponse
    {
        // Check Permissions
        checkPermission('Add User');

        // Response
        $user = $this->userService->storeOrUpdate($request->validated());

        return response()->success(
            __('User created successfully'),
            new UserResource($user),
            Response::HTTP_CREATED
        );
    }

    /**
     * @route /api/v1/users/{id}
     * @method Get
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        // Check Permissions
        checkPermission('Edit User');

        // Response
        $user = $this->userService->get($id, ['roles','user_info']);

        return response()->success(
            __('User details'),
            new UserResource($user),
            Response::HTTP_OK
        );
    }

    /**
     * @route /api/v1/users/{id}
     * @method Put|Patch
     * @param UserRequest $request
     * @return JsonResponse
     */
    public function update(UserRequest $request, $id): JsonResponse
    {
        // Check Permissions
        if (auth()->id() != $id){
            checkPermission('Edit User');
        }

        // Response
        $user = $this->userService->storeOrUpdate($request->validated(), $id);

        return response()->success(
            __('User updated successfully'),
            new UserResource($user),
            Response::HTTP_ACCEPTED
        );
    }

    /**
     * @route /api/v1/users/{id}
     * @method Delete
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        // Check Permissions
        checkPermission('Delete User');

        // Response
        $this->userService->delete($id);

        return response()->success(__('User deleted successfully'));
    }

    /**
     * @route /api/v1/users/trashed
     *
     * @method Get
     * @return JsonResponse
     */
    public function getAllTrashed(): JsonResponse
    {
        // Check Permissions
        checkPermission('Trashed User');

        return response()->success(
            __("Users Trashed list"),
            UserResource::collection($this->userService->getUserTrashedPaginateData())->response()->getData()
        );
    }

    public function restore(int|string $ids)
    {
        // Check Permissions
        checkPermission('Restore User');

        $this->userService->restore($ids);
        return response()->success(__("User restored successfully"));
    }

    public function forceDelete(int|string $ids)
    {
        // Check Permissions
        checkPermission('Force Delete User');

        $this->userService->forceDelete($ids);
        return response()->success("User permanently deleted");
    }
}
