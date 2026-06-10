<?php

namespace App\Services;

use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\Enrollment;
use App\Models\GradingScale;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\DB;
use Exception;

class FinalResultService
{
    protected GradeCalculationService $calculationService;

    public function __construct(GradeCalculationService $calculationService)
    {
        $this->calculationService = $calculationService;
    }

    /**
     * Calcula y guarda el resultado final anual global de un estudiante.
     */
    public function calculateForStudent(int $enrollmentId): FinalResult
    {
        $enrollment = Enrollment::with('section.academicYear.gradingSystem')->findOrFail($enrollmentId);
        $gradingSystem = $enrollment->section->academicYear->gradingSystem;

        if (!$gradingSystem) {
            throw new Exception('No hay un sistema de calificación configurado.');
        }

        // 1. Obtener todos los resultados finales por materia
        $subjectResults = FinalSubjectResult::where('enrollment_id', $enrollmentId)->get();

        if ($subjectResults->isEmpty()) {
            throw new Exception('No se encontraron resultados finales por materia para este estudiante.');
        }

        // 2. Calcular promedio general anual
        $finalAverage = $this->calculationService->calculateFinalGeneralAverage($subjectResults);

        // 3. Contar materias perdidas
        $failedSubjects = $subjectResults->where('approval_status', 'FAILED')->count();

        // 4. Determinar promoción
        // Buscamos configuración en system_settings o usamos valor por defecto (2)
        $maxFailedAllowed = (int) SystemSetting::where('key', 'max_failed_subjects_for_promotion')->value('value') ?: 2;
        
        $isPromotedByAverage = $finalAverage >= (float) $gradingSystem->passing_score;
        $isPromotedBySubjects = $failedSubjects <= $maxFailedAllowed;

        $isPromoted = $isPromotedByAverage && $isPromotedBySubjects;

        // 5. Buscar nivel de desempeño global
        $scale = GradingScale::where('grading_system_id', $gradingSystem->id)
            ->where('min_score', '<=', $finalAverage)
            ->where('max_score', '>=', $finalAverage)
            ->first();

        // 6. Guardar resultado
        return FinalResult::updateOrCreate(
            ['enrollment_id' => $enrollmentId],
            [
                'grading_scale_id' => $scale?->id,
                'final_average'    => round($finalAverage, $gradingSystem->decimal_places ?? 2),
                'final_status'     => $isPromoted ? 'PROMOVIDO' : 'REPROBADO',
                'is_promoted'      => $isPromoted,
                'failed_subjects'  => $failedSubjects,
            ]
        );
    }

    /**
     * Calcula los resultados finales y el ranking para toda una sección.
     */
    public function calculateForSection(int $sectionId): void
    {
        $enrollments = Enrollment::where('section_id', $sectionId)->active()->get();

        foreach ($enrollments as $enrollment) {
            try {
                $this->calculateForStudent($enrollment->id);
            } catch (Exception $e) {
                continue;
            }
        }

        // Después de calcular todos, generamos el ranking de la sección
        $this->calculateRanking($sectionId);
    }

    /**
     * Calcula la posición en el ranking para los estudiantes de una sección.
     */
    public function calculateRanking(int $sectionId): void
    {
        $results = FinalResult::whereHas('enrollment', function ($q) use ($sectionId) {
            $q->where('section_id', $sectionId);
        })
        ->orderBy('final_average', 'desc')
        ->get();

        $position = 1;
        foreach ($results as $result) {
            $result->update(['ranking_position' => $position]);
            $position++;
        }
    }
}
