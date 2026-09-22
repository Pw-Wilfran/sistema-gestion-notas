<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGradeRequest;
use App\Http\Resources\GradeResource;
use App\Models\Activity;
use App\Models\Grade;
use App\Models\Period;
use App\Services\GradeService;
use App\Services\PeriodResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeController extends Controller
{
    protected GradeService $gradeService;
    protected PeriodResultService $periodResultService;

    public function __construct(GradeService $gradeService, PeriodResultService $periodResultService)
    {
        $this->gradeService = $gradeService;
        $this->periodResultService = $periodResultService;
    }

    /**
     * PUT /api/grades/{grade}
     * Actualiza una nota individual de forma atómica y recalcula los resultados del periodo.
     */
    public function update(UpdateGradeRequest $request, Grade $grade): GradeResource
    {
        $this->authorize('update', $grade);

        return DB::transaction(function () use ($request, $grade) {
            // Regla 10: Bloquear bajo lock pesimista si el periodo está cerrado o inactivo
            $period = Period::where('id', $grade->activity->period_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$period->is_active || $period->status !== 'ACTIVE') {
                throw ValidationException::withMessages([
                    'grade_id' => 'No se puede actualizar esta nota porque el periodo está inactivo o cerrado.'
                ]);
            }

            if ($period->periodClosing && $period->periodClosing->grades_closed) {
                throw ValidationException::withMessages([
                    'grade_id' => 'No se puede actualizar esta nota porque el registro de calificaciones para este periodo está cerrado.'
                ]);
            }

            // Validar que el valor esté dentro del rango del GradingSystem
            $assignment = $grade->activity->assignment()->with('academicYear.gradingSystem')->firstOrFail();
            $gradingSystem = $assignment->academicYear?->gradingSystem;
            $value = (float) $request->validated('value');

            if ($gradingSystem && ($value < $gradingSystem->min_value || $value > $gradingSystem->max_value)) {
                throw ValidationException::withMessages([
                    'value' => "La nota {$value} está fuera del rango permitido ({$gradingSystem->min_value} - {$gradingSystem->max_value})."
                ]);
            }

            $userId = $request->user()?->id ?? $grade->graded_by;

            // Actualizar ÚNICAMENTE value y graded_by (no se permite alterar enrollment_id ni activity_id)
            $grade->update([
                'value' => $value,
                'graded_by' => $userId,
            ]);

            // Recalcular resultados del periodo atómicamente
            $this->periodResultService->calculateForAssignment($assignment->id, $period->id, true);

            return new GradeResource($grade->load(['enrollment.student.user', 'activity']));
        });
    }

    /**
     * DELETE /api/grades/{grade}
     * Elimina una nota individual de forma atómica y recalcula los resultados del periodo.
     */
    public function destroy(Grade $grade): JsonResponse
    {
        $this->authorize('delete', $grade);

        return DB::transaction(function () use ($grade) {
            // Regla 10: Bloquear bajo lock pesimista si el periodo está cerrado o inactivo
            $period = Period::where('id', $grade->activity->period_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$period->is_active || $period->status !== 'ACTIVE') {
                throw ValidationException::withMessages([
                    'grade_id' => 'No se puede eliminar esta nota porque el periodo está inactivo o cerrado.'
                ]);
            }

            if ($period->periodClosing && $period->periodClosing->grades_closed) {
                throw ValidationException::withMessages([
                    'grade_id' => 'No se puede eliminar esta nota porque el registro de calificaciones para este periodo está cerrado.'
                ]);
            }

            $assignmentId = $grade->activity->assignment_id;
            $periodId = $period->id;
            $enrollmentId = $grade->enrollment_id;
            $courseSubjectId = $grade->activity->assignment?->course_subject_id;

            $grade->delete();

            // Evitar promedios huérfanos/desfasados si el estudiante queda sin notas completas
            if ($courseSubjectId) {
                $periodResult = \App\Models\PeriodResult::where('enrollment_id', $enrollmentId)
                    ->where('period_id', $periodId)
                    ->where('course_subject_id', $courseSubjectId)
                    ->first();

                if ($periodResult) {
                    $periodResult->delete();
                }
            }

            // Recalcular resultados del periodo atómicamente tras la eliminación
            $this->periodResultService->calculateForAssignment($assignmentId, $periodId, true);

            return response()->json(['message' => 'Nota eliminada correctamente.']);
        });
    }

    /**
     * POST /api/activities/{activity}/grades/bulk
     * Registra o actualiza masivamente las notas de una actividad.
     */
    public function bulkStore(\App\Http\Requests\Api\GradeBulkRequest $request, Activity $activity): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $institutionId = $user->institution_id;

        $count = $this->gradeService->bulkStore(
            $activity,
            $request->validated('grades'),
            $user->id,
            $institutionId
        );

        return response()->json([
            'message' => "Se registraron {$count} calificaciones exitosamente.",
        ]);
    }
}
