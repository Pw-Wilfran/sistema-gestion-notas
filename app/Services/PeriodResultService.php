<?php

namespace App\Services;

use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\GradingScale;
use App\Models\AcademicAssignment;
use App\Models\Enrollment;
use Illuminate\Support\Facades\DB;
use Exception;

class PeriodResultService
{
    protected GradeCalculationService $calculationService;

    public function __construct(GradeCalculationService $calculationService)
    {
        $this->calculationService = $calculationService;
    }

    /**
     * Calcula y guarda los resultados del periodo para un grupo entero (sección) en una materia.
     */
    public function calculateForAssignment(int $assignmentId, int $periodId): void
    {
        $assignment = AcademicAssignment::with(['academicYear.gradingSystem', 'section'])->findOrFail($assignmentId);
        $period = Period::findOrFail($periodId);

        // 1. Validar que el periodo está ACTIVO o CLOSING
        if (!in_array($period->status, ['ACTIVE', 'CLOSING'])) {
            throw new Exception("El periodo no permite cálculos en su estado actual: {$period->status}");
        }

        // 2. Validar que el periodo pertenece al año académico de la asignación
        if ($period->academic_year_id !== $assignment->academic_year_id) {
            throw new Exception('El periodo no pertenece al año académico de la asignación.');
        }

        $gradingSystem = $assignment->academicYear->gradingSystem;
        if (!$gradingSystem) {
            throw new Exception('No hay un sistema de calificación configurado para este año académico.');
        }

        // 3. Obtener todos los estudiantes matriculados en esta sección
        $enrollments = Enrollment::where('section_id', $assignment->section_id)
            ->active()
            ->get();

        if ($enrollments->isEmpty()) {
            throw new Exception('No hay estudiantes matriculados en este grupo.');
        }

        DB::transaction(function () use ($assignment, $period, $enrollments, $gradingSystem) {
            foreach ($enrollments as $enrollment) {
                $this->calculateAndStoreSingle($enrollment, $assignment, $period, $gradingSystem);
            }
        });
    }

    /**
     * Calcula y guarda los resultados para todas las materias de una sección (grupo).
     */
    public function calculateForSection(int $sectionId, int $periodId): void
    {
        $assignments = AcademicAssignment::where('section_id', $sectionId)
            ->active()
            ->get();

        if ($assignments->isEmpty()) {
            throw new Exception('No hay materias asignadas a este grupo.');
        }

        foreach ($assignments as $assignment) {
            $this->calculateForAssignment($assignment->id, $periodId);
        }
    }

    /**
     * Calcula y guarda el resultado para un estudiante individual en una materia.
     */
    private function calculateAndStoreSingle(Enrollment $enrollment, AcademicAssignment $assignment, Period $period, $gradingSystem): void
    {
        // 4. Validar que existen notas antes de calcular
        $hasGrades = \App\Models\Grade::where('enrollment_id', $enrollment->id)
            ->whereIn('activity_id', function($query) use ($assignment, $period) {
                $query->select('id')
                    ->from('activities')
                    ->where('assignment_id', $assignment->id)
                    ->where('period_id', $period->id);
            })->exists();

        if (!$hasGrades) {
            return; // No calculamos si no hay notas para este estudiante en esta materia/periodo
        }

        $average = $this->calculationService->calculateSubjectAverage(
            $enrollment->id,
            $assignment->id,
            $period->id
        );

        // 5. Verificar si existe una nivelación (Recovery) para este estudiante/materia/periodo
        $recovery = \App\Models\Recovery::where('enrollment_id', $enrollment->id)
            ->where('course_subject_id', $assignment->course_subject_id)
            ->where('period_id', $period->id)
            ->first();

        // Si existe una nivelación, el promedio final es el de la nivelación (final_score)
        // si este es mayor al promedio calculado de las actividades.
        if ($recovery && $recovery->final_score > $average) {
            $average = $recovery->final_score;
        }

        // Buscar escala de calificación (Nivel de Desempeño)
        $scale = GradingScale::where('grading_system_id', $gradingSystem->id)
            ->where('min_score', '<=', $average)
            ->where('max_score', '>=', $average)
            ->first();

        PeriodResult::updateOrCreate(
            [
                'enrollment_id'     => $enrollment->id,
                'period_id'         => $period->id,
                'course_subject_id' => $assignment->course_subject_id,
            ],
            [
                'grading_scale_id' => $scale?->id,
                'subject_average'  => round($average, $gradingSystem->decimal_places ?? 2),
                'approval_status'  => $average >= $gradingSystem->passing_score ? 'APPROVED' : 'FAILED',
            ]
        );
    }
}
