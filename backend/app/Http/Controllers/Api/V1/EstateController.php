<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Estate\StoreEstateRequest;
use App\Http\Requests\Estate\UpdateEstateRequest;
use App\Http\Resources\EstateResource;
use App\Models\Estate;
use App\Services\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EstateController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $estates = Estate::query()
            ->withCount(['blocks', 'units'])
            ->when($request->search, fn ($query, $search) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%"))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return EstateResource::collection($estates);
    }

    public function store(StoreEstateRequest $request, OrganizationContext $context): JsonResponse
    {
        $organization = $context->get();

        if ($organization) {
            $plan = $organization->subscription?->plan;
            $estateCount = Estate::query()->count();

            if ($plan && $estateCount >= $plan->max_estates) {
                return response()->json([
                    'message' => 'Estate limit reached for your current plan. Please upgrade to add more estates.',
                ], 403);
            }
        }

        $estate = Estate::create($request->validated());

        return response()->json([
            'data' => new EstateResource($estate),
        ], 201);
    }

    public function show(Estate $estate): JsonResponse
    {
        $estate->loadCount(['blocks', 'units']);

        return response()->json([
            'data' => new EstateResource($estate),
        ]);
    }

    public function update(UpdateEstateRequest $request, Estate $estate): JsonResponse
    {
        $estate->update($request->validated());

        return response()->json([
            'data' => new EstateResource($estate->fresh()),
        ]);
    }

    public function destroy(Estate $estate): JsonResponse
    {
        $estate->delete();

        return response()->json(['message' => 'Estate deleted successfully']);
    }
}
