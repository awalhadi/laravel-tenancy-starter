<?php

namespace App\Services\V1\System\Plan;

use App\Services\V1\BaseService;
use App\Services\V1\ServiceResponse;
use App\Models\System\Plan;
use App\Http\Requests\V1\System\Plan\PlanRequest;
use App\Utils\GlobalConstant;
use Illuminate\Database\Eloquent\Model;

class SystemPlanService extends BaseService
{
    public function __construct(Plan $model)
    {
        parent::__construct($model);
    }

    public function createOrUpdate(PlanRequest $request, int|string $id = null): ServiceResponse
    {
        try {
            $validatedData = $request->validated();
            $order = 0;

            if ($id) {
                $plan = $this->model->find($id);
                if (!$plan) {
                    return ServiceResponse::notFound('Plan not found');
                }
                $this->model = $plan;
            } else {
                // Check if plan with same name exists (case-insensitive)
                $name = strtolower($validatedData['name']);
                $plan = $this->model::whereRaw('LOWER(name) = ?', [$name])->first();
                if ($plan) {
                    return ServiceResponse::error('Plan already exists', null, null, 409);
                }
            }

            $order = $id ? $plan->order : $this->model->max('order') + 1;

            $plan = $this->model->updateOrCreate([
                'name' => $validatedData['name'],
            ], [
                'name'        => $validatedData['name'],
                'label'       => $validatedData['label'] ?? $validatedData['name'],
                'is_free'     => $validatedData['is_free'] ?? false,
                'has_trial'   => $validatedData['has_trial'] ?? false,
                'trial_days'  => $validatedData['trial_days'] ?? 0,
                'description' => $validatedData['description'] ?? null,
                'status'      => $validatedData['status'] ?? GlobalConstant::STATUS_ACTIVE,
                'order'       => $order,
            ]);

            if ($request->has('prices')) {
                $this->handlePlanPrices($request, $plan);
            }

            if ($request->has('features')) {
                $this->handlePlanFeatures($request, $plan);
            }

            $message = $id ? 'Plan updated successfully' : 'Plan created successfully';
            $plan = $this->model::with('prices', 'features')->find($plan->id);
            return ServiceResponse::success($message, $plan);

        } catch (\Exception $e) {
            $this->logErrorResponse($e);
            return ServiceResponse::error('Failed to save plan: ' . $e->getMessage());
        }
    }

    /**
     * Handle plan prices creation/update
     */
    private function handlePlanPrices(PlanRequest $request, Model $plan): void
    {
        if (!$request->has('prices')) {
            return;
        }

        $oldPrices = $plan->prices->pluck('id')->toArray();
        $newItems = [];
        $newPrices = $request->input('prices', []);

        foreach ($newPrices as $price) {
            $requestPriceId = $price['id'] ?? null;

            if (in_array($requestPriceId, $oldPrices)) {
                $oldPrice = $plan->prices()->where('id', $requestPriceId)->first();
                $newItems[] = $oldPrice->id;

                $plan->prices()
                    ->where('id', $requestPriceId)
                    ->where('plan_id', $plan->id)
                    ->update([
                        'regular_price'     => $price['regular_price'] ?? $oldPrice->regular_price,
                        'old_price'         => $price['old_price'] ?? $oldPrice->old_price,
                        'currency'          => $price['currency'] ?? $oldPrice->currency,
                        'duration_type'     => $price['duration_type'] ?? $oldPrice->duration_type,
                        'duration_interval' => $price['duration_interval'] ?? $oldPrice->duration_interval,
                        'status'            => $price['status'] ?? $oldPrice->status,
                    ]);
            } else {
                $order = $plan->prices()->max('order') + 1;
                $planPrice = $plan->prices()->create([
                    'plan_id'           => $plan->id,
                    'regular_price'     => $price['regular_price'],
                    'old_price'         => $price['old_price'],
                    'currency'          => $price['currency'] ?? GlobalConstant::DEFAULT_CURRENCY,
                    'duration_type'     => $price['duration_type'] ?? GlobalConstant::DEFAULT_DURATION_TYPE,
                    'duration_interval' => $price['duration_interval'] ?? GlobalConstant::DEFAULT_DURATION_INTERVAL,
                    'status'            => $price['status'] ?? GlobalConstant::STATUS_ACTIVE,
                    'order'             => $order,
                ]);
                $newItems[] = $planPrice->id;
            }
        }

        $toBeDeletePrices = array_diff($oldPrices, $newItems);
        if (!empty($toBeDeletePrices)) {
            $plan->prices()->whereIn('id', $toBeDeletePrices)->delete();
        }
    }

    /**
     * Handle plan features creation/update
     */
    private function handlePlanFeatures(PlanRequest $request, Model $plan): void
    {
        if (!$request->has('features')) {
            return;
        }

        $oldFeatures = $plan->features->pluck('id')->toArray();
        $newItems = [];
        $newFeatures = $request->input('features', []);

        foreach ($newFeatures as $feature) {
            $requestFeatureId = $feature['id'] ?? null;

            if (in_array($requestFeatureId, $oldFeatures)) {
                $oldFeature = $plan->features()->where('id', $requestFeatureId)->first();
                $newItems[] = $oldFeature->id;

                $plan->features()
                    ->where('id', $requestFeatureId)
                    ->where('plan_id', $plan->id)
                    ->update([
                        'name'        => $feature['name'],
                        'value'       => $feature['value'] ?? $oldFeature->value,
                        'description' => $feature['description'] ?? $oldFeature->description,
                        'type'        => $feature['type'] ?? $oldFeature->type,
                        'status'      => $feature['status'] ?? $oldFeature->status,
                    ]);
            } else {
                $planFeature = $plan->features()->create([
                    'plan_id'    => $plan->id,
                    'name'       => $feature['name'],
                    'value'      => $feature['value'],
                    'description' => $feature['description'] ?? null,
                    'type'       => $feature['type'] ?? GlobalConstant::PLAN_FEATURE_TYPE_TEXT,
                    'status'     => $feature['status'] ?? GlobalConstant::STATUS_ACTIVE,
                ]);
                $newItems[] = $planFeature->id;
            }
        }

        $toBeDeleteFeatures = array_diff($oldFeatures, $newItems);
        if (!empty($toBeDeleteFeatures)) {
            $plan->features()->whereIn('id', $toBeDeleteFeatures)->delete();
        }
    }
}
