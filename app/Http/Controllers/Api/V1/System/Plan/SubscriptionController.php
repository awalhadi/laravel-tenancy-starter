<?php

namespace App\Http\Controllers\Api\V1\System\Plan;

use Illuminate\Http\Request;
use App\Services\V1\System\Plan\SubscriptionService;
use App\Http\Requests\V1\System\Plan\SubscriptionCreateRequest;
use App\Http\Controllers\Controller;

class SubscriptionController extends Controller
{
    // subscription service
    protected $subscriptionService;

    public function __construct(SubscriptionService $subscriptionService)
    {
        $this->subscriptionService = $subscriptionService;
    }

    public function createSubscription(SubscriptionCreateRequest $request)
    {
        // Check Permissions
        $request->validated();
        $subscription = $this->subscriptionService->createSubscription($request);
        return response()->json($subscription);
    }
}
