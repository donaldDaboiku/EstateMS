<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'current_organization_id' => $this->current_organization_id,
            'current_organization' => $this->whenLoaded('currentOrganization', fn () => [
                'id' => $this->currentOrganization->id,
                'name' => $this->currentOrganization->name,
                'slug' => $this->currentOrganization->slug,
            ]),
            'organizations' => $this->whenLoaded('organizations', fn () => $this->organizations->map(fn ($org) => [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'role' => $org->pivot->role,
            ])),
        ];
    }
}
