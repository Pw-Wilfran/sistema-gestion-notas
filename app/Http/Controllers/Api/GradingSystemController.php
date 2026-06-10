<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GradingSystem;
use App\Http\Resources\GradingSystemResource;
use App\Http\Requests\StoreGradingSystemRequest;
use App\Http\Requests\UpdateGradingSystemRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class GradingSystemController extends Controller
{
    /**
     * GET /api/master/grading-systems
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $systems = GradingSystem::query()
            ->with('gradingScales')
            ->when($request->filled('search'), fn ($q) =>
                $q->where('name', 'like', "%{$request->search}%"))
            ->when($request->filled('type'), fn ($q) =>
                $q->where('type', $request->type))
            ->when($request->filled('is_active'), fn ($q) =>
                $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));
 
        return GradingSystemResource::collection($systems);
    }
 
    /**
     * POST /api/master/grading-systems
     */
    public function store(StoreGradingSystemRequest $request): GradingSystemResource
    {
        $system = GradingSystem::create($request->validated());
 
        return new GradingSystemResource($system->load('gradingScales'));
    }
 
    /**
     * GET /api/master/grading-systems/{grading_system}
     */
    public function show(GradingSystem $gradingSystem): GradingSystemResource
    {
        return new GradingSystemResource($gradingSystem->load('gradingScales'));
    }
 
    /**
     * PUT /api/master/grading-systems/{grading_system}
     */
    public function update(UpdateGradingSystemRequest $request, GradingSystem $gradingSystem): GradingSystemResource
    {
        $gradingSystem->update($request->validated());
 
        return new GradingSystemResource($gradingSystem->fresh()->load('gradingScales'));
    }
 
    /**
     * DELETE /api/master/grading-systems/{grading_system}
     */
    public function destroy(GradingSystem $gradingSystem): JsonResponse
    {
        if ($gradingSystem->academicYears()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un sistema de calificación vinculado a años académicos.',
            ], 422);
        }
 
        $gradingSystem->delete();
 
        return response()->json(['message' => 'Sistema de calificación eliminado correctamente.'], 200);
    }
 
    /**
     * PATCH /api/master/grading-systems/{grading_system}/toggle
     */
    public function toggle(GradingSystem $gradingSystem): GradingSystemResource
    {
        $gradingSystem->update(['is_active' => ! $gradingSystem->is_active]);

        return new GradingSystemResource($gradingSystem->fresh()->load('gradingScales'));
    }
}
