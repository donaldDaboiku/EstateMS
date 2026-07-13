<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\PropertyUnit;
use Illuminate\Http\JsonResponse;

class PlanLimitService
{
    public function canAddUnit(Organization $organization): bool
    {
        $plan = $organization->subscription?->plan;

        if (! $plan) {
            return true;
        }

        return PropertyUnit::query()->count() < $plan->max_units;
    }

    public function unitLimitResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Unit limit reached for your current plan. Please upgrade to add more units.',
        ], 403);
    }
}
