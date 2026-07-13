<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PropertyUnit\StorePropertyUnitRequest;
use App\Http\Requests\PropertyUnit\UpdatePropertyUnitRequest;
use App\Http\Resources\PropertyUnitResource;
use App\Models\Estate;
use App\Models\PropertyUnit;
use App\Services\OrganizationContext;
use App\Services\PlanLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PropertyUnitController extends Controller
{
    public function index(Estate $estate, Request $request): AnonymousResourceCollection
    {
        $units = PropertyUnit::query()
            ->where('estate_id', $estate->id)
            ->with(['block', 'activeLease.tenant'])
            ->when($request->block_id, fn ($q, $id) => $q->where('block_id', $id))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->search, fn ($q, $s) => $q->where('unit_code', 'like', "%{$s}%"))
            ->latest()
            ->paginate($request->integer('per_page', 50));

        return PropertyUnitResource::collection($units);
    }

    public function store(
        StorePropertyUnitRequest $request,
        Estate $estate,
        OrganizationContext $context,
        PlanLimitService $planLimits,
    ): JsonResponse {
        $organization = $context->get();

        if ($organization && ! $planLimits->canAddUnit($organization)) {
            return $planLimits->unitLimitResponse();
        }

        $data = $request->validated();
        abort_unless(
            $estate->blocks()->where('id', $data['block_id'])->exists(),
            422,
            'Block does not belong to this estate.'
        );

        $unit = PropertyUnit::create(array_merge($data, ['estate_id' => $estate->id]));

        return response()->json([
            'data' => new PropertyUnitResource($unit->load('block')),
        ], 201);
    }

    public function show(Estate $estate, PropertyUnit $unit): JsonResponse
    {
        abort_unless($unit->estate_id === $estate->id, 404);

        return response()->json([
            'data' => new PropertyUnitResource($unit->load(['block', 'activeLease.tenant'])),
        ]);
    }

    public function update(UpdatePropertyUnitRequest $request, Estate $estate, PropertyUnit $unit): JsonResponse
    {
        abort_unless($unit->estate_id === $estate->id, 404);

        if ($request->filled('block_id')) {
            abort_unless(
                $estate->blocks()->where('id', $request->block_id)->exists(),
                422,
                'Block does not belong to this estate.'
            );
        }

        $unit->update($request->validated());

        return response()->json([
            'data' => new PropertyUnitResource($unit->fresh()->load('block')),
        ]);
    }

    public function destroy(Estate $estate, PropertyUnit $unit): JsonResponse
    {
        abort_unless($unit->estate_id === $estate->id, 404);

        if ($unit->activeLease()->exists()) {
            return response()->json(['message' => 'Cannot delete a unit with an active lease.'], 422);
        }

        $unit->delete();

        return response()->json(['message' => 'Unit deleted successfully']);
    }
}
