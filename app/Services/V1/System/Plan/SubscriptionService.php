<?php
namespace App\Services\V1\System\Plan;

use App\Services\V1\ServiceResponse;
use App\Services\V1\BaseService;
use App\Models\System\Tenant;
use App\Models\System\Subscriptions;
use App\Models\System\PlanPrice;
use App\Models\System\PlanGateway;
use App\Models\System\Plan;
use App\Models\System\PaymentHistory;
use App\Http\Requests\V1\System\Plan\SubscriptionCreateRequest;
use Illuminate\Support\Str;

class SubscriptionService extends BaseService
{
    public function __construct(Subscriptions $model)
    {
       parent::__construct($model);
    }

    // TODO:: add methods here for creating a new Subscription
    public function createSubscription(SubscriptionCreateRequest $request): ServiceResponse
    {
        $data = $request->validated();
        $plan = Plan::find($data['plan_id']);
        $tenant = Tenant::find($data['tenant_id']);
        $planGateway = PlanGateway::with('planPrice')->find($data['plan_gateway_id']);
        $planPrice = $planGateway->planPrice;
        // Cancel any existing active subscriptions
        $this->cancelActiveSubscriptions($tenant);


        // Handle trial period
        $trialEndDate = $plan->getTrialEndDateFromNow();


        // Calculate end date based on plan price
        $planEndDate = $planPrice->calculateEndDate();


        // create subscription
        $subscription = $tenant->subscriptions()->create([
            'plan_id'       => $plan->id,
            'plan_price_id' => $planPrice->id,
            'plan_gateway_id' => $planGateway->id,
            'started_at'    => $plan->has_trial ? $trialEndDate : now(),
            'ends_at'       => $planEndDate,
            'trial_ends_at' => $trialEndDate,
            'status'        => $plan->has_trial
                    ? Subscriptions::STATUS_ON_TRIAL
                    : Subscriptions::STATUS_ACTIVE,
            'renewal_date'  => $planEndDate,
        ]);

        // subscription payment history added
        // generate transaction id
        $transactionId = Str::random(10);
        $this->addPaymentHistory($subscription, $planPrice, $tenant, $transactionId);

        return ServiceResponse::success('Subscription created successfully', $data);
    }

    // TODO:: add methods here for update Subscription

    // TODO:: add methods here for cancel Subscription

    // TODO:: add methods here for renewing the Subscription

    // TODO:: add methods here for reactivate Subscription


    // ===============  helper methods  ===============>
    private function cancelActiveSubscriptions(Tenant $tenant)
    {
        if ($tenant->hasActiveSubscription()) {
            $tenant->activeSubscription()->update([
                'status'        => Subscriptions::STATUS_CANCELLED,
                'canceled_at'   => now(),
                'ends_at'       => now(),
                'trial_ends_at' => now(),
            ]);
        }
    }


    private function handleTrialPeriod(Tenant $tenant, Plan $plan)
    {
        if ($plan->trial_period_days > 0) {
            $tenant->activeSubscription()->update([
                'trial_ends_at' => now()->addDays($plan->trial_period_days),
                'status' => 'on_trial',
            ]);
        }
    }

    // add payment history
    private function addPaymentHistory(Subscriptions $subscription, PlanPrice $planPrice, Tenant $tenant, $transactionId)
    {
        $paymentHistory = $subscription->paymentHistories()->create([
            'tenant_id' => $tenant->id,
            'transaction_id' => $transactionId,
            'status' => PaymentHistory::STATUS_PAID,
            'amount' => $planPrice->price,
            'payment_method' => 'cash',
            'currency' => 'paid'
        ]);
    }


    // ===============  helper methods  ===============>


}
