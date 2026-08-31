<?php

namespace App\Services;

use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\Enrollment;
use App\Models\CourseSubject;
use App\Models\GradingScale;
use App\Models\SystemSetting;
use App\Models\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\ValidationException;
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
     * @param int $enrollmentId
     * @return FinalResult
     * @throws ValidationException|Exception
     */
    public function calculateForStudent(int $enrollmentId): FinalResult
    {
        return DB::transaction(function () use ($enrollmentId) {
            $enrollment = Enrollment::with('section.academicYear.gradingSystem')->findOrFail($enrollmentId);
            $academicYear = $enrollment->section->academicYear;
            $gradingSystem = $academicYear->gradingSystem;

            // Validaciones obligatorias (reglas 2, 3, 14, etc.)
            $this->validatePrerequisites($enrollment, $academicYear);

            // 1. Obtener todos los resultados finales por materia
            $subjectResults = FinalSubjectResult::where('enrollment_id', $enrollmentId)->get();

            // 2. Calcular promedio general anual (regla 4)
            $finalAverage = $this->calculationService->calculateFinalGeneralAverage($subjectResults);

            // 3. Contar materias perdidas (regla 8)
            $failedSubjects = $subjectResults->where('is_failed', true)->count();

            // 4. Determinar promoción (reglas 6,7,9)
            $maxFailedAllowed = (int) (SystemSetting::where('key', 'max_failed_subjects_for_promotion')->value('value') ?? 1);
            $isPromotedByAverage = $finalAverage >= (float) $gradingSystem->passing_score;
            $isPromotedBySubjects = $failedSubjects <= $maxFailedAllowed;
            $isPromoted = $isPromotedByAverage && $isPromotedBySubjects;

            // 5. Determinar final_status
            $finalStatus = $isPromoted ? 'APPROVED' : 'FAILED';

            // 6. Buscar nivel de desempeño global (regla 5)
            $scale = GradingScale::where('grading_system_id', $gradingSystem->id)
                ->where('min_score', '<=', $finalAverage)
                ->where('max_score', '>=', $finalAverage)
                ->first();

            // Obtener datos antiguos para auditoría
            $oldResult = FinalResult::where('enrollment_id', $enrollmentId)->first();
            $oldData = $oldResult ? $oldResult->toArray() : null;

            // 7. Guardar/actualizar resultado (regla 13: unique enrollment)
            $finalResult = FinalResult::updateOrCreate(
                ['enrollment_id' => $enrollmentId],
                [
                    'institution_id'   => $enrollment->institution_id,
                    'grading_scale_id' => $scale?->id,
                    'final_average'    => round($finalAverage, $gradingSystem->decimal_places ?? 2),
                    'final_status'     => $finalStatus,
                    'is_promoted'      => $isPromoted,
                    'failed_subjects'  => $failedSubjects,
                    'ranking_position' => null, // Se calculará después para toda la sección
                ]
            );

            // 8. Registrar auditoría (regla16)
            $this->logAudit(
                $enrollment->student->user_id ?? 1,
                $finalResult,
                $oldData,
                $finalResult->toArray()
            );

            return $finalResult;
        });
    }

    /**
     * Calcula los resultados finales y el ranking para toda una sección.
     * @param int $sectionId
     * @return array
     */
    public function calculateForSection(int $sectionId): array
    {
        $enrollments = Enrollment::where('section_id', $sectionId)->active()->get();
        $results = [];
        $errors = [];

        foreach ($enrollments as $enrollment) {
            try {
                $results[] = $this->calculateForStudent($enrollment->id);
            } catch (Exception $e) {
                $errors[$enrollment->id] = $e->getMessage();
            }
        }

        // Después de calcular todos, generamos el ranking de la sección (regla10)
        $this->calculateRanking($sectionId);

        return ['results' => $results, 'errors' => $errors];
    }

    /**
     * Calcula los resultados para todo un año académico.
     * @param int $academicYearId
     * @return array
     */
    public function calculateForAcademicYear(int $academicYearId): array
    {
        $sections = \App\Models\Section::where('academic_year_id', $academicYearId)->get();
        $allResults = [];
        $allErrors = [];

        foreach ($sections as $section) {
            $sectionResult = $this->calculateForSection($section->id);
            $allResults[$section->id] = $sectionResult['results'];
            $allErrors[$section->id] = $sectionResult['errors'];
        }

        return ['results' => $allResults, 'errors' => $allErrors];
    }

    /**
     * Calcula la posición en el ranking para los estudiantes de una sección.
     * @param int $sectionId
     * @return void
     */
    public function calculateRanking(int $sectionId): void
    {
        $results = FinalResult::whereHas('enrollment', function ($q) use ($sectionId) {
            $q->where('section_id', $sectionId);
        })
        ->orderBy('final_average', 'desc')
        ->orderBy('id', 'asc')
        ->get();

        $position = 1;
        $previousAverage = null;

        foreach ($results as $index => $result) {
            if ($previousAverage !== null && $result->final_average < $previousAverage) {
                $position = $index + 1;
            }

            $result->update(['ranking_position' => $position]);
            $previousAverage = $result->final_average;
        }
    }

    /**
     * Valida prerequisitos antes de calcular.
     * @param Enrollment $enrollment
     * @param \App\Models\AcademicYear $academicYear
     * @return void
     * @throws ValidationException
     */
    protected function validatePrerequisites(Enrollment $enrollment, \App\Models\AcademicYear $academicYear): void
    {
        // Regla: Matrícula activa
        if (!$enrollment->is_active) {
            throw ValidationException::withMessages([
                'enrollment_id' => 'La matrícula no está activa.'
            ]);
        }

        // Validar que el año académico NO esté cerrado (si está cerrado, bloquear)
        if ($academicYear->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'academic_year_id' => 'El año académico está cerrado, no se puede recalcular.'
            ]);
        }

        // Regla14: Año académico listo (opcional, pero al menos todos los periodos cerrados)
        $openPeriods = \App\Models\Period::where('academic_year_id', $academicYear->id)
            ->where('status', '!=', 'CLOSED')
            ->exists();
        if ($openPeriods) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'Hay periodos que no están cerrados.'
            ]);
        }

        // Regla3: Todas las materias deben tener FINAL_SUBJECT_RESULT
        $courseSubjects = CourseSubject::where('course_id', $enrollment->section->course_id)->active()->get();
        foreach ($courseSubjects as $cs) {
            $hasFinalSubjectResult = FinalSubjectResult::where('enrollment_id', $enrollment->id)
                ->where('course_subject_id', $cs->id)
                ->exists();
            if (!$hasFinalSubjectResult) {
                throw ValidationException::withMessages([
                    'course_subject_id' => "No existe resultado final para la materia con ID {$cs->id}."
                ]);
            }
        }
    }

    /**
     * Registra auditoría.
     * @param int $userId
     * @param FinalResult $finalResult
     * @param array|null $oldData
     * @param array $newData
     * @return void
     */
    protected function logAudit(int $userId, FinalResult $finalResult, ?array $oldData, array $newData): void
    {
        Audit::create([
            'user_id'        => $userId,
            'affected_table' => 'final_results',
            'action'         => $oldData ? 'UPDATED' : 'CREATED',
            'old_data'       => $oldData,
            'new_data'       => $newData,
            'created_at'     => now(),
            'ip_address'     => Request::ip(),
        ]);
    }
}
