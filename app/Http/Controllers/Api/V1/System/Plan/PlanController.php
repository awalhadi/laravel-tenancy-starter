<?php

namespace App\Http\Controllers\Api\V1\System\Plan;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use App\Services\V1\System\Plan\SystemPlanService;
use App\Models\User;
use App\Models\System\Plan;
use App\Http\Resources\V1\System\Plan\PlanResource;
use App\Http\Resources\V1\System\Plan\PlanListResource;
use App\Http\Requests\V1\System\Plan\PlanRequest;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HandlesServiceResponses;
use App\Utils\GlobalConstant;

class PlanController extends Controller
{
    use HandlesServiceResponses;
    public $systemPlanService;

    public function __construct(
        SystemPlanService $systemPlanService
    ) {
        $this->systemPlanService = $systemPlanService;
    }

    public function index(Request $request): JsonResponse
    {
        // Check Permissions
        if (Auth::user()->user_type === User::SYSTEM_USER) {
            checkPermission('List Plan');
        }

        $plans = $this->systemPlanService->getPaginateData();

        return response()->success(
            __('Plan lists'),
            PlanListResource::collection($plans)->response()->getData()
        );
    }

    public function store(PlanRequest $request): JsonResponse
    {
        $request->validated();
        // Check Permissions
        if (auth()->user()->user_type === User::SYSTEM_USER) {
            checkPermission('Create Plan');
        }

        $response = $this->systemPlanService->createOrUpdate($request);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success(
            __('Plan created successfully'),
            PlanResource::make($response->getData())
        );
    }

    public function show(int|string $id): JsonResponse
    {
        $plan = $this->systemPlanService->get($id);
        return response()->success(__('Plan fetched successfully'), PlanResource::make($plan));
    }

    // update plan
    public function update(PlanRequest $request, $id): JsonResponse
    {
        // Check Permissions
        if (auth()->user()->user_type === User::SYSTEM_USER) {
            checkPermission('Update Plan');
        }

        $response = $this->systemPlanService->createOrUpdate($request, $id);

        if (!$response->isSuccessful()) {
            return response()->error($response->getMessage());
        }

        return response()->success($response->getMessage(), PlanResource::make($response->getData()));
    }

    public function destroy(int|string $id): JsonResponse
    {
         // Check Permissions
        if (auth()->user()->user_type === User::SYSTEM_USER) {
            checkPermission('Delete Plan');
        }
        $this->systemPlanService->delete($id);
        return response()->success(__('Plan deleted successfully'));
    }

    // force delete plan
    public function forceDelete($id): JsonResponse
    {
        // Check Permissions
        if (auth()->user()->user_type === User::SYSTEM_USER) {
            checkPermission('Force Delete Plan');
        }
        $this->systemPlanService->forceDelete($id);
        return response()->success(__('Plan force deleted successfully'));
    }

    // restore plan
    public function restore($id): JsonResponse
    {
        $this->systemPlanService->restore($id);
        return response()->success(__('Plan restored successfully'));
    }

    //bulk delete plan
    public function bulkDelete(Request $request): JsonResponse
    {
        // Check Permissions
        if (auth()->user()->user_type === User::SYSTEM_USER) {
            checkPermission('Bulk Delete Plan');
        }

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:plans,id'
        ]);

        $response = $this->systemPlanService->bulkDelete($request->ids);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success(__('Plan bulk deleted successfully'));
    }

    public function bulkForceDelete(Request $request): JsonResponse
    {
        // Check Permissions
        if (auth()->user()->user_type === User::SYSTEM_USER) {
            checkPermission('Bulk Force Delete Plan');
        }

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:plans,id'
        ]);

        $response = $this->systemPlanService->bulkForceDelete($request->ids);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success(__('Plan bulk force deleted successfully'));
    }

    public function bulkRestore(Request $request): JsonResponse
    {
        // Check Permissions
        if (auth()->user()->user_type === User::SYSTEM_USER) {
            checkPermission('Bulk Restore Plan');
        }

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:plans,id'
        ]);

        $response = $this->systemPlanService->bulkRestore($request->ids);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success(__('Plan bulk restored successfully'));
    }

    public function toggleStatus(int|string $id): JsonResponse
    {
        // Check Permissions
        if (auth()->user()->user_type === User::SYSTEM_USER) {
            checkPermission('Toggle Plan Status');
        }

        $response = $this->systemPlanService->toggleStatus($id);

        if (!$response->isSuccessful()) {
            return response()->error($response->getMessage());
        }

        // return $this->successResponse(
        //     __('Plan status toggled successfully'),
        //     PlanResource::make($response->getData())
        // );
        return response()->success($response->getMessage(), PlanResource::make($response->getData()));
    }

    public function bulkChangeStatus(Request $request): JsonResponse
    {
        // Check Permissions
        if (auth()->user()->user_type === User::SYSTEM_USER) {
            checkPermission('Bulk Change Plan Status');
        }

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:plans,id',
            'status' => 'required|string|in:' . GlobalConstant::STATUS_ACTIVE . ',' . GlobalConstant::STATUS_INACTIVE,
        ]);

        $response = $this->systemPlanService->bulkActionStatus($request->ids, $request->status);
        if(!$response->isSuccessful()){
            return response()->error($response->getMessage());
        }
        return response()->success(__('Plan bulk status changed successfully'));
    }
}
