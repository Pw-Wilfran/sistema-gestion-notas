<?php

namespace App\Services;

use App\Models\FinalSubjectResult;
use App\Models\PeriodResult;
use App\Models\Enrollment;
use App\Models\CourseSubject;
use App\Models\GradingScale;
use App\Models\AcademicYear;
use Illuminate\Support\Facades\DB;
use Exception;

class FinalSubjectResultService
{
    protected GradeCalculationService $calculationService;

    public function __construct(GradeCalculationService $calculationService)
    {
        $this->calculationService = $calculationService;
    }

    /**
     * Calcula y guarda el resultado final anual de una materia para un estudiante.
     */
    public function calculateForStudent(int $enrollmentId, int $courseSubjectId): FinalSubjectResult
    {
        $enrollment = Enrollment::with('section.academicYear.gradingSystem')->findOrFail($enrollmentId);
        $academicYear = $enrollment->section->academicYear;
        $gradingSystem = $academicYear->gradingSystem;

        if (!$gradingSystem) {
            throw new Exception('No hay un sistema de calificación configurado para este año académico.');
        }

        // 1. Obtener todos los resultados de periodo para esta materia y año
        $periodResults = PeriodResult::with('period')
            ->where('enrollment_id', $enrollmentId)
            ->where('course_subject_id', $courseSubjectId)
            ->whereHas('period', function ($q) use ($academicYear) {
                $q->where('academic_year_id', $academicYear->id);
            })
            ->get();

        if ($periodResults->isEmpty()) {
            throw new Exception('No se encontraron resultados de periodo para esta materia.');
        }

        // 2. Calcular promedio final anual
        $finalAverage = $this->calculationService->calculateFinalSubjectAverage($periodResults);

        // 3. Contar periodos perdidos
        $periodsFailed = $periodResults->where('approval_status', 'FAILED')->count();

        // 4. Buscar escala de calificación
        $scale = GradingScale::where('grading_system_id', $gradingSystem->id)
            ->where('min_score', '<=', $finalAverage)
            ->where('max_score', '>=', $finalAverage)
            ->first();

        // 5. Determinar aprobación (Regla: promedio >= passing_score Y periodos perdidos < 3)
        // Nota: La regla de periodos perdidos puede variar según la institución.
        $passingScore = (float) $gradingSystem->passing_score;
        $isFailedByAverage = $finalAverage < $passingScore;
        $isFailedByPeriods = $periodsFailed >= 3; // Regla de ejemplo: pierde con 3 o más periodos perdidos

        $isFailed = $isFailedByAverage || $isFailedByPeriods;
        $approvalStatus = $isFailed ? 'FAILED' : 'APPROVED';

        // 6. Guardar o actualizar
        return FinalSubjectResult::updateOrCreate(
            [
                'enrollment_id'     => $enrollmentId,
                'course_subject_id' => $courseSubjectId,
            ],
            [
                'grading_scale_id' => $scale?->id,
                'final_average'    => round($finalAverage, $gradingSystem->decimal_places ?? 2),
                'approval_status'  => $approvalStatus,
                'periods_failed'   => $periodsFailed,
                'is_failed'        => $isFailed,
            ]
        );
    }

    /**
     * Calcula los resultados finales para todas las materias de un estudiante.
     */
    public function calculateAllForStudent(int $enrollmentId): void
    {
        $courseSubjects = CourseSubject::whereHas('course', function ($q) use ($enrollmentId) {
            $q->whereHas('sections', function ($sq) use ($enrollmentId) {
                $sq->whereHas('enrollments', fn($eq) => $eq->where('id', $enrollmentId));
            });
        })->get();

        foreach ($courseSubjects as $cs) {
            try {
                $this->calculateForStudent($enrollmentId, $cs->id);
            } catch (Exception $e) {
                // Omitir materias sin resultados de periodo
                continue;
            }
        }
    }

    /**
     * Calcula los resultados finales para toda una sección (grupo).
     */
    public function calculateForSection(int $sectionId): void
    {
        $enrollments = Enrollment::where('section_id', $sectionId)->active()->get();

        foreach ($enrollments as $enrollment) {
            $this->calculateAllForStudent($enrollment->id);
        }
    }
}
