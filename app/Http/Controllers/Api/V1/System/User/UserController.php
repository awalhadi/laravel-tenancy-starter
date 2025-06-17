<?php

namespace App\Http\Controllers\Api\V1\System\User;

use App\Helpers\LogActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Services\V1\System\User\UserService;
use App\Http\Requests\V1\System\User\UserRequest;
use App\Http\Resources\V1\System\User\UserResource;

class UserController extends Controller
{
    public function __construct(private UserService $userService)
    {
    }

    /**
     * @route /api/v1/all-users
     * @method Get
     * @param Request $request
     * @return JsonResponse
     */
    public function allUsers(Request $request): JsonResponse
    {
        return response()->success(
            __('All Users list'),
            UserResource::collection($this->userService->getAllUsers($request->user_type ?? null))
        );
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
        $searchKey=$request->searchKey;
        // Response
        return response()->success(
            __('Users list'),
            UserResource::collection($this->userService->getPaginateData(['roles'],searchKey:$searchKey))->response()->getData()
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

        logActivity('Create New System User');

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
        $user = $this->userService->get($id, 'roles');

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
        checkPermission('Edit User');

        logActivity('Update System User');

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

        logActivity('Delete System User');

        // Response
        $this->userService->delete($id);

        return response()->success(__('User deleted successfully'));
    }
}
