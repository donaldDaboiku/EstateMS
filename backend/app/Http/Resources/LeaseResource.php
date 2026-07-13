<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenant_id,
            'property_unit_id' => $this->property_unit_id,
            'lease_start_date' => $this->lease_start_date?->toDateString(),
            'lease_end_date' => $this->lease_end_date?->toDateString(),
            'agreed_rent' => (float) $this->agreed_rent,
            'rent_cycle' => $this->rent_cycle,
            'security_deposit' => (float) $this->security_deposit,
            'service_charge' => (float) $this->service_charge,
            'status' => $this->status,
            'tenant' => new TenantResource($this->whenLoaded('tenant')),
            'property_unit' => new PropertyUnitResource($this->whenLoaded('propertyUnit')),
            'invoices_count' => $this->whenCounted('invoices'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
