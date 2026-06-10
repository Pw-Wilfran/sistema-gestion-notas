<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\AreaResource;
use App\Models\Area;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\StoreAreaRequest;
use App\Http\Requests\UpdateAreaRequest;
use Illuminate\Http\JsonResponse;

class AreaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $areas = Area::query()
            ->withCount('subjects')
            ->when($request->filled('search'), fn ($q) =>
                $q->where('name', 'like', "%{$request->search}%"))
            ->when($request->filled('is_active'), fn ($q) =>
                $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        return AreaResource::collection($areas);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAreaRequest $request): AreaResource
    {
        $area = Area::create($request->validated());

        return new AreaResource($area);
    }

    /**
     * GET /api/master/areas/{area}
     */
    public function show(Area $area): AreaResource
    {
        $area->loadCount('subjects');

        return new AreaResource($area);
    }

    /**
     * PUT /api/master/areas/{area}
     */
    public function update(UpdateAreaRequest $request, Area $area): AreaResource
    {
        $area->update($request->validated());

        return new AreaResource($area->fresh()->loadCount('subjects'));
    }

    /**
     * DELETE /api/master/areas/{area}
     */
    public function destroy(Area $area): JsonResponse
    {
        if ($area->subjects()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un área que tiene materias asociadas.',
            ], 422);
        }

        $area->delete();

        return response()->json(['message' => 'Área eliminada correctamente.'], 200);
    }

    /**
     * PATCH /api/master/areas/{area}/toggle
     */
    public function toggle(Area $area): AreaResource
    {
        $area->update(['is_active' => ! $area->is_active]);

        return new AreaResource($area->fresh());
    }
}
