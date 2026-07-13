<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Services\OrganizationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetOrganizationContext
{
    public function __construct(private OrganizationContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $organizationId = $request->header('X-Organization-Id')
            ?? $user->current_organization_id;

        if ($organizationId) {
            $organization = Organization::query()
                ->whereKey($organizationId)
                ->whereHas('users', fn ($query) => $query->where('users.id', $user->id))
                ->first();

            if ($organization) {
                $this->context->set($organization);
            }
        }

        if ($this->context->get() === null) {
            $organization = $user->organizations()->first();

            if ($organization) {
                $this->context->set($organization);
                $user->update(['current_organization_id' => $organization->id]);
            }
        }

        return $next($request);
    }
}
