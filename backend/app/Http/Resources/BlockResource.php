<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BlockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'estate_id' => $this->estate_id,
            'name' => $this->name,
            'description' => $this->description,
            'units_count' => $this->whenCounted('units'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
