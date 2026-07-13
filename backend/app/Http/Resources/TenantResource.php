<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => trim("{$this->first_name} {$this->last_name}"),
            'phone' => $this->phone,
            'email' => $this->email,
            'national_id' => $this->national_id,
            'next_of_kin' => $this->next_of_kin,
            'lease' => new LeaseResource($this->whenLoaded('lease')),
            'leases' => LeaseResource::collection($this->whenLoaded('leases')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
