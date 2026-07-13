<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\CheckoutRequest;
use App\Http\Resources\PlanResource;
use App\Models\BillingTransaction;
use App\Models\Plan;
use App\Services\OrganizationContext;
use App\Services\PaystackService;
use App\Services\SubscriptionBillingService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function plans(): JsonResponse
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'data' => PlanResource::collection($plans),
            'currency' => config('paystack.currency', 'NGN'),
            'mock_mode' => config('paystack.mock_mode'),
        ]);
    }

    public function subscription(OrganizationContext $context, SubscriptionBillingService $billing): JsonResponse
    {
        $organization = $context->get();

        if (! $organization) {
            return response()->json(['message' => 'No organization context.'], 422);
        }

        return response()->json([
            'subscription' => $billing->subscriptionSummary($organization),
        ]);
    }

    public function checkout(
        CheckoutRequest $request,
        OrganizationContext $context,
        SubscriptionBillingService $billing,
        PaystackService $paystack,
    ): JsonResponse {
        $organization = $context->get();

        if (! $organization) {
            return response()->json(['message' => 'No organization context.'], 422);
        }

        $plan = Plan::query()->findOrFail($request->validated('plan_id'));
        $billingCycle = $request->validated('billing_cycle');

        try {
            $transaction = $billing->createCheckoutTransaction(
                $organization,
                $plan,
                $billingCycle,
                $request->user()->id,
            );

            $billingEmail = $paystack->resolveBillingEmail($request->user(), $organization);

            $init = $paystack->initializeTransaction($transaction, $billingEmail);

            return response()->json([
                'reference' => $init['reference'],
                'authorization_url' => $init['authorization_url'],
                'mock' => $init['mock'],
                'amount' => (float) $transaction->amount,
                'currency' => $transaction->currency,
                'plan' => new PlanResource($plan),
                'billing_cycle' => $billingCycle,
                'billing_email' => $billingEmail,
            ]);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function verify(
        Request $request,
        OrganizationContext $context,
        PaystackService $paystack,
        SubscriptionBillingService $billing,
    ): JsonResponse {
        $request->validate(['reference' => ['required', 'string']]);

        $organization = $context->get();
        $transaction = BillingTransaction::query()
            ->where('reference', $request->reference)
            ->where('organization_id', $organization?->id)
            ->firstOrFail();

        if ($transaction->status === 'paid') {
            return response()->json([
                'message' => 'Payment already verified.',
                'subscription' => $billing->subscriptionSummary($organization),
            ]);
        }

        if (! $paystack->verifyTransaction($transaction->reference)) {
            return response()->json(['message' => 'Payment verification failed.'], 422);
        }

        $subscription = $billing->activateFromTransaction($transaction);

        return response()->json([
            'message' => 'Subscription activated successfully.',
            'subscription' => $billing->subscriptionSummary($organization->fresh()),
            'plan' => new PlanResource($subscription->plan),
        ]);
    }
}
