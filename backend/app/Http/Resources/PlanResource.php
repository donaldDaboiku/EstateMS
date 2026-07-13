<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price_monthly' => (float) $this->price_monthly,
            'price_yearly' => (float) $this->price_yearly,
            'max_estates' => $this->max_estates,
            'max_units' => $this->max_units,
            'max_team_members' => $this->max_team_members,
            'features' => $this->features ?? [],
            'is_active' => $this->is_active,
        ];
    }
}
