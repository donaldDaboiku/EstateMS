<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'Perfect for independent landlords managing a small portfolio.',
                'price_monthly' => 0,
                'price_yearly' => 0,
                'max_estates' => 2,
                'max_units' => 25,
                'max_team_members' => 2,
                'features' => ['estates', 'units', 'leases', 'invoicing'],
                'sort_order' => 1,
            ],
            [
                'name' => 'Growth',
                'slug' => 'growth',
                'description' => 'For growing property management companies.',
                'price_monthly' => 29000,
                'price_yearly' => 290000,
                'max_estates' => 10,
                'max_units' => 200,
                'max_team_members' => 10,
                'features' => ['estates', 'units', 'leases', 'invoicing', 'reports', 'team'],
                'sort_order' => 2,
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'description' => 'Unlimited scale with priority support.',
                'price_monthly' => 119000,
                'price_yearly' => 1190000,
                'max_estates' => 999,
                'max_units' => 9999,
                'max_team_members' => 50,
                'features' => ['estates', 'units', 'leases', 'invoicing', 'reports', 'team', 'api', 'priority_support'],
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
