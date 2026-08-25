<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGradeRequest;
use App\Http\Resources\GradeResource;
use App\Models\Activity;
use App\Models\Grade;
use App\Services\GradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class GradeController extends Controller
{
    protected GradeService $gradeService;

    public function __construct(GradeService $gradeService)
    {
        $this->gradeService = $gradeService;
    }

    /**
     * PUT /api/grades/{grade}
     * Actualiza una nota individual.
     */
    public function update(StoreGradeRequest $request, Grade $grade): GradeResource
    {
        $this->authorize('update', $grade);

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
        $this->authorize('delete', $grade);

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
