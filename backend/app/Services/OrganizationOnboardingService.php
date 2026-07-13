<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationOnboardingService
{
    public function register(User $user, string $organizationName): Organization
    {
        return DB::transaction(function () use ($user, $organizationName) {
            $organization = Organization::create([
                'name' => $organizationName,
                'slug' => $this->uniqueSlug($organizationName),
                'email' => $user->email,
                'onboarded_at' => now(),
            ]);

            $organization->users()->attach($user->id, [
                'role' => 'owner',
                'joined_at' => now(),
            ]);

            $user->update(['current_organization_id' => $organization->id]);

            $starterPlan = Plan::query()->where('slug', 'starter')->first();

            if ($starterPlan) {
                Subscription::create([
                    'organization_id' => $organization->id,
                    'plan_id' => $starterPlan->id,
                    'status' => 'trialing',
                    'billing_cycle' => 'monthly',
                    'trial_ends_at' => now()->addDays(14),
                    'starts_at' => now(),
                ]);
            }

            return $organization;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (Organization::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
