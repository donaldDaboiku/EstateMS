<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lease\StoreLeaseRequest;
use App\Http\Resources\LeaseResource;
use App\Models\Lease;
use App\Services\LeaseService;
use App\Services\RentCalculationService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LeaseController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $leases = Lease::query()
            ->with(['tenant', 'propertyUnit.estate', 'propertyUnit.block'])
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->search, function ($q, $search) {
                $q->whereHas('tenant', fn ($t) => $t
                    ->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return LeaseResource::collection($leases);
    }

    public function store(StoreLeaseRequest $request, LeaseService $leaseService): JsonResponse
    {
        try {
            $lease = $leaseService->create($request->validated());

            return response()->json(['data' => new LeaseResource($lease)], 201);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(Lease $lease): JsonResponse
    {
        return response()->json([
            'data' => new LeaseResource($lease->load(['tenant', 'propertyUnit.estate', 'propertyUnit.block'])),
        ]);
    }

    public function terminate(Lease $lease, LeaseService $leaseService): JsonResponse
    {
        if ($lease->status !== 'active') {
            return response()->json(['message' => 'Only active leases can be terminated.'], 422);
        }

        $lease = $leaseService->terminate($lease);

        return response()->json(['data' => new LeaseResource($lease->load(['tenant', 'propertyUnit']))]);
    }

    public function renewTest(Lease $lease, RentCalculationService $rentService): JsonResponse
    {
        return response()->json([
            'success' => true,
            'lease_id' => $lease->id,
            'renewal' => $rentService->quoteIncrement($lease),
        ]);
    }

    public function renew(Lease $lease, LeaseService $leaseService): JsonResponse
    {
        try {
            $result = $leaseService->renew($lease);

            return response()->json(array_merge(['success' => true], $result));
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
