<?php

namespace App\Services;

use App\Models\BillingTransaction;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriptionBillingService
{
    public function priceForPlan(Plan $plan, string $billingCycle): float
    {
        return (float) ($billingCycle === 'yearly' ? $plan->price_yearly : $plan->price_monthly);
    }

    public function createCheckoutTransaction(
        Organization $organization,
        Plan $plan,
        string $billingCycle,
        ?int $userId = null,
    ): BillingTransaction {
        $amount = $this->priceForPlan($plan, $billingCycle);

        if ($amount <= 0) {
            throw new \DomainException('This plan does not require payment.');
        }

        return BillingTransaction::create([
            'organization_id' => $organization->id,
            'plan_id' => $plan->id,
            'user_id' => $userId,
            'reference' => 'est_'.$organization->id.'_'.Str::lower(Str::random(12)),
            'billing_cycle' => $billingCycle,
            'amount' => $amount,
            'currency' => config('paystack.currency', 'NGN'),
            'status' => 'pending',
            'metadata' => [
                'plan_slug' => $plan->slug,
                'organization_slug' => $organization->slug,
            ],
        ]);
    }

    public function activateFromTransaction(BillingTransaction $transaction): Subscription
    {
        return DB::transaction(function () use ($transaction) {
            $transaction->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            $endsAt = $transaction->billing_cycle === 'yearly'
                ? now()->addYear()
                : now()->addMonth();

            $subscription = Subscription::updateOrCreate(
                ['organization_id' => $transaction->organization_id],
                [
                    'plan_id' => $transaction->plan_id,
                    'status' => 'active',
                    'billing_cycle' => $transaction->billing_cycle,
                    'trial_ends_at' => null,
                    'starts_at' => now(),
                    'ends_at' => $endsAt,
                    'cancelled_at' => null,
                ]
            );

            return $subscription->load('plan');
        });
    }

    public function subscriptionSummary(Organization $organization): array
    {
        $subscription = $organization->subscription?->load('plan');

        if (! $subscription) {
            return [
                'status' => 'none',
                'is_active' => false,
                'is_on_trial' => false,
                'plan' => null,
                'trial_ends_at' => null,
                'ends_at' => null,
                'days_remaining' => 0,
            ];
        }

        $isOnTrial = $organization->isOnTrial();
        $endsAt = $isOnTrial ? $subscription->trial_ends_at : $subscription->ends_at;
        $daysRemaining = $endsAt ? max(0, now()->diffInDays($endsAt, false)) : 0;

        return [
            'status' => $subscription->status,
            'is_active' => $subscription->isActive(),
            'is_on_trial' => $isOnTrial,
            'plan' => $subscription->plan,
            'billing_cycle' => $subscription->billing_cycle,
            'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String(),
            'ends_at' => $subscription->ends_at?->toIso8601String(),
            'days_remaining' => $daysRemaining,
        ];
    }
}
