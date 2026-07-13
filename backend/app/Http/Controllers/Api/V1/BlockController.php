<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Block\StoreBlockRequest;
use App\Http\Requests\Block\UpdateBlockRequest;
use App\Http\Resources\BlockResource;
use App\Models\Block;
use App\Models\Estate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BlockController extends Controller
{
    public function index(Estate $estate, Request $request): AnonymousResourceCollection
    {
        $blocks = $estate->blocks()
            ->withCount('units')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->latest()
            ->paginate($request->integer('per_page', 50));

        return BlockResource::collection($blocks);
    }

    public function store(StoreBlockRequest $request, Estate $estate): JsonResponse
    {
        $block = $estate->blocks()->create($request->validated());

        return response()->json(['data' => new BlockResource($block)], 201);
    }

    public function show(Estate $estate, Block $block): JsonResponse
    {
        abort_unless($block->estate_id === $estate->id, 404);
        $block->loadCount('units');

        return response()->json(['data' => new BlockResource($block)]);
    }

    public function update(UpdateBlockRequest $request, Estate $estate, Block $block): JsonResponse
    {
        abort_unless($block->estate_id === $estate->id, 404);
        $block->update($request->validated());

        return response()->json(['data' => new BlockResource($block->fresh())]);
    }

    public function destroy(Estate $estate, Block $block): JsonResponse
    {
        abort_unless($block->estate_id === $estate->id, 404);
        $block->delete();

        return response()->json(['message' => 'Block deleted successfully']);
    }
}
