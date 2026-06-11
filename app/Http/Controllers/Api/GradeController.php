<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkGradeRequest;
use App\Http\Requests\StoreGradeRequest;
use App\Http\Resources\GradeResource;
use App\Models\Activity;
use App\Models\Grade;
use App\Services\GradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class GradeController extends Controller
{
    protected GradeService $gradeService;

    public function __construct(GradeService $gradeService)
    {
        $this->gradeService = $gradeService;
    }

    /**
     * GET /api/activities/{activity}/grades
     * Lista las notas de una actividad específica.
     */
    public function index(Activity $activity): AnonymousResourceCollection
    {
        $grades = $this->gradeService->getGradesByActivity($activity);
        return GradeResource::collection($grades);
    }

    /**
     * POST /api/activities/{activity}/grades
     * Registro masivo de notas para una actividad.
     */
    public function store(BulkGradeRequest $request, Activity $activity): JsonResponse
    {
        try {
            // Regla 10: Bloquear si el periodo está cerrado
            if ($activity->period->status === 'CLOSED') {
                throw ValidationException::withMessages([
                    'activity_id' => 'No se pueden registrar notas porque el periodo académico está cerrado.'
                ]);
            }

            $data = $request->validated();
            $this->gradeService->store(
                $activity, 
                $data['grades'], 
                $data['graded_by'] ?? null
            );

            return response()->json([
                'message' => 'Notas registradas correctamente.',
                'data'    => GradeResource::collection($this->gradeService->getGradesByActivity($activity->load('assignment')))
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * PUT /api/grades/{grade}
     * Actualiza una nota individual.
     */
    public function update(StoreGradeRequest $request, Grade $grade): GradeResource
    {
        // Regla 10: Bloquear si el periodo está cerrado
        $grade->load('activity.period');
        if ($grade->activity->period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'grade_id' => 'No se puede actualizar esta nota porque el periodo está cerrado.'
            ]);
        }

        $grade->update($request->validated());

        return new GradeResource($grade->load(['enrollment.student.user', 'activity']));
    }

    /**
     * DELETE /api/grades/{grade}
     */
    public function destroy(Grade $grade): JsonResponse
    {
        // Regla 10: Bloquear si el periodo está cerrado
        $grade->load('activity.period');
        if ($grade->activity->period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'grade_id' => 'No se puede eliminar esta nota porque el periodo está cerrado.'
            ]);
        }

        $grade->delete();
        return response()->json(['message' => 'Nota eliminada correctamente.']);
    }
}
