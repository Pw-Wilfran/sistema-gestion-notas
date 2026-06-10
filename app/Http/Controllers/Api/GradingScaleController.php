<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreGradingScaleRequest;
use App\Http\Requests\UpdateGradingScaleRequest;
use App\Http\Resources\GradingScaleResource;
use App\Models\GradingScale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GradingScaleController extends Controller
{
    /**
     * GET /api/master/grading-scales
     * Filtros: grading_system_id, is_passing, search
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $scales = GradingScale::query()
            ->with('gradingSystem')
            ->when($request->filled('grading_system_id'), fn ($q) =>
                $q->where('grading_system_id', $request->grading_system_id))
            ->when($request->filled('is_passing'), fn ($q) =>
                $q->where('is_passing', filter_var($request->is_passing, FILTER_VALIDATE_BOOLEAN)))
            ->when($request->filled('search'), fn ($q) =>
                $q->where('name', 'like', "%{$request->search}%"))
            ->orderBy('grading_system_id')
            ->orderBy('min_score')
            ->paginate($request->integer('per_page', 15));

        return GradingScaleResource::collection($scales);
    }

    /**
     * POST /api/master/grading-scales
     */
    public function store(StoreGradingScaleRequest $request): JsonResponse
    {
        // Validar que los rangos no se solapen dentro del mismo sistema
        $overlap = GradingScale::where('grading_system_id', $request->grading_system_id)
            ->where(fn ($q) =>
                $q->whereBetween('min_score', [$request->min_score, $request->max_score])
                    ->orWhereBetween('max_score', [$request->min_score, $request->max_score])
                    ->orWhere(fn ($q2) =>
                        $q2->where('min_score', '<=', $request->min_score)
                            ->where('max_score', '>=', $request->max_score))
            )->exists();

        if ($overlap) {
            return response()->json([
                'message' => 'El rango de puntaje se solapa con una escala existente.',
                'errors'  => ['min_score' => ['Los rangos no pueden solaparse.']],
            ], 422);
        }

        $scale = GradingScale::create($request->validated());

        return response()->json(new GradingScaleResource($scale->load('gradingSystem')), 201);
    }

    /**
     * GET /api/master/grading-scales/{grading_scale}
     */
    public function show(GradingScale $gradingScale): GradingScaleResource
    {
        return new GradingScaleResource($gradingScale->load('gradingSystem'));
    }

    /**
     * PUT /api/master/grading-scales/{grading_scale}
     */
    public function update(UpdateGradingScaleRequest $request, GradingScale $gradingScale): JsonResponse
    {
        $overlap = GradingScale::where('grading_system_id', $request->grading_system_id)
            ->where('id_grading_scale', '!=', $gradingScale->id_grading_scale)
            ->where(fn ($q) =>
                $q->whereBetween('min_score', [$request->min_score, $request->max_score])
                    ->orWhereBetween('max_score', [$request->min_score, $request->max_score])
                    ->orWhere(fn ($q2) =>
                        $q2->where('min_score', '<=', $request->min_score)
                            ->where('max_score', '>=', $request->max_score))
            )->exists();

        if ($overlap) {
            return response()->json([
                'message' => 'El rango de puntaje se solapa con una escala existente.',
                'errors'  => ['min_score' => ['Los rangos no pueden solaparse.']],
            ], 422);
        }

        $gradingScale->update($request->validated());

        return response()->json(new GradingScaleResource($gradingScale->fresh()->load('gradingSystem')));
    }

    /**
     * DELETE /api/master/grading-scales/{grading_scale}
     */
    public function destroy(GradingScale $gradingScale): JsonResponse
    {
        $gradingScale->delete();

        return response()->json(['message' => 'Escala eliminada correctamente.'], 200);
    }
}
