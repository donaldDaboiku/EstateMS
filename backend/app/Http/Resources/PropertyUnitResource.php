<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyUnitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'estate_id' => $this->estate_id,
            'block_id' => $this->block_id,
            'unit_code' => $this->unit_code,
            'unit_type' => $this->unit_type,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'size_sqm' => $this->size_sqm,
            'parking_slots' => $this->parking_slots,
            'is_furnished' => $this->is_furnished,
            'base_rent' => (float) $this->base_rent,
            'service_charge' => (float) $this->service_charge,
            'rent_cycle' => $this->rent_cycle,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'block' => new BlockResource($this->whenLoaded('block')),
            'estate' => new EstateResource($this->whenLoaded('estate')),
            'active_lease' => new LeaseResource($this->whenLoaded('activeLease')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
