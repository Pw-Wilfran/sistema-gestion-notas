<?php

namespace App\Services;

use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\Enrollment;
use App\Models\CourseSubject;
use App\Models\GradingScale;
use App\Models\SystemSetting;
use App\Models\Audit;
use App\Models\Period;
use App\Models\EnrollmentRotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\EnrollmentSubject;
use App\Models\Activity;
use App\Models\PeriodResult;
use Illuminate\Support\Collection;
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
     * @param Enrollment|int $enrollmentInput
     * @param int|null $maxFailedAllowed
     * @return FinalResult
     * @throws ValidationException|Exception
     */
    public function calculateForStudent(Enrollment|int $enrollmentInput, ?int $maxFailedAllowed = null): FinalResult
    {
        return DB::transaction(function () use ($enrollmentInput, $maxFailedAllowed) {
            $enrollment = ($enrollmentInput instanceof Enrollment)
                ? $enrollmentInput
                : Enrollment::with('section.academicYear.gradingSystem', 'student.user')->findOrFail($enrollmentInput);

            $academicYear = $enrollment->section->academicYear;
            $gradingSystem = $academicYear->gradingSystem;

            // 1. Obtener todos los resultados finales por materia
            $subjectResults = FinalSubjectResult::where('enrollment_id', $enrollment->id)->get();

            // Validaciones obligatorias (reglas 2, 3, 14, etc.)
            $this->validatePrerequisites($enrollment, $academicYear, $subjectResults);

            // 2. Calcular promedio general anual (regla 4)
            $finalAverage = $this->calculationService->calculateFinalGeneralAverage($subjectResults);

            // 3. Contar materias perdidas (regla 8)
            $failedSubjects = $subjectResults->where('is_failed', true)->count();

            // 4. Determinar promoción (reglas 6,7,9)
            if ($maxFailedAllowed === null) {
                $maxFailedAllowed = (int) (SystemSetting::where('key', 'max_failed_subjects_for_promotion')->value('value') ?? 1);
            }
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
            $oldResult = FinalResult::where('enrollment_id', $enrollment->id)->first();
            $oldData = $oldResult ? $oldResult->toArray() : null;

            // 7. Guardar/actualizar resultado (regla 13: unique enrollment)
            $finalResult = FinalResult::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                [
                    'institution_id'   => $enrollment->institution_id,
                    'grading_scale_id' => $scale?->id,
                    'final_average'    => round($finalAverage, $gradingSystem->decimal_places ?? 2),
                    'final_status'     => $finalStatus,
                    'is_promoted'      => $isPromoted,
                    'failed_subjects'  => $failedSubjects,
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
        $enrollments = Enrollment::where('section_id', $sectionId)
            ->active()
            ->with('section.academicYear.gradingSystem', 'student.user')
            ->get();

        $maxFailedAllowed = (int) (SystemSetting::where('key', 'max_failed_subjects_for_promotion')->value('value') ?? 1);

        $results = [];
        $errors = [];

        foreach ($enrollments as $enrollment) {
            try {
                $results[] = $this->calculateForStudent($enrollment, $maxFailedAllowed);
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

            // Evitar UPDATE si la posición no ha cambiado
            if ($result->ranking_position !== $position) {
                $result->update(['ranking_position' => $position]);
            }
            $previousAverage = $result->final_average;
        }
    }

    /**
     * Valida prerequisitos antes de calcular.
     * @param Enrollment $enrollment
     * @param \App\Models\AcademicYear $academicYear
     * @param Collection $subjectResults
     * @return void
     * @throws ValidationException
     */
    protected function validatePrerequisites(
        Enrollment $enrollment,
        \App\Models\AcademicYear $academicYear,
        Collection $subjectResults
    ): void {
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

        // Regla14: Año académico listo (al menos todos los periodos cerrados)
        $openPeriods = Period::where('academic_year_id', $academicYear->id)
            ->where('status', '!=', 'CLOSED')
            ->exists();
        if ($openPeriods) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'Hay periodos que no están cerrados.'
            ]);
        }

        // Regla 3 & P0-D.4: Validar FinalSubjectResult según si la materia es regular o rotativa cursada
        $periods = Period::where('academic_year_id', $academicYear->id)
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        $studentRotationGroupIds = EnrollmentRotationGroup::where('enrollment_id', $enrollment->id)
            ->where('is_active', true)
            ->pluck('rotation_group_id');

        $sectionRotationSubjectIds = RotationGroupSubject::whereHas('rotationGroup', function ($q) use ($enrollment) {
            $q->where('section_id', $enrollment->section_id);
        })->pluck('course_subject_id')->unique()->toArray();

        $subjectResultsMap = $subjectResults->keyBy('course_subject_id');

        $courseSubjects = CourseSubject::where('course_id', $enrollment->section->course_id)
            ->active()
            ->get();

        foreach ($courseSubjects as $cs) {
            $isRotation = in_array($cs->id, $sectionRotationSubjectIds);
            $isRequired = true;

            if ($isRotation) {
                // Materia rotativa: solo obligatoria si el estudiante efectivamente la cursó
                $isRequired = $this->hasStudentTakenRotationSubject(
                    $enrollment,
                    $cs->id,
                    $studentRotationGroupIds,
                    $periods
                );
            }

            if ($isRequired && !$subjectResultsMap->has($cs->id)) {
                throw ValidationException::withMessages([
                    'course_subject_id' => "No existe resultado final para la materia con ID {$cs->id}."
                ]);
            }
        }
    }

    /**
     * Determina si el estudiante efectivamente cursó una materia rotativa.
     * Reutiliza exactamente el mismo criterio académico de FinalSubjectResultService.
     */
    protected function hasStudentTakenRotationSubject(
        Enrollment $enrollment,
        int $courseSubjectId,
        Collection $studentRotationGroupIds,
        Collection $periods
    ): bool {
        $studentInRotationGroup = RotationGroupSubject::whereIn('rotation_group_id', $studentRotationGroupIds)
            ->where('course_subject_id', $courseSubjectId)
            ->exists();

        $hasRotationEnrollment = EnrollmentSubject::where('enrollment_id', $enrollment->id)
            ->where('course_subject_id', $courseSubjectId)
            ->where('type', 'ROTATION')
            ->where('is_active', true)
            ->exists();

        if (!$studentInRotationGroup && !$hasRotationEnrollment) {
            return false;
        }

        // Períodos donde el estudiante estuvo inscrito o programado para esta rotación
        $enrolledPeriodIds = EnrollmentSubject::where('enrollment_id', $enrollment->id)
            ->where('course_subject_id', $courseSubjectId)
            ->where('type', 'ROTATION')
            ->where('is_active', true)
            ->whereNotNull('period_id')
            ->pluck('period_id')
            ->toArray();

        if (empty($enrolledPeriodIds) && $studentRotationGroupIds->isNotEmpty()) {
            $enrolledPeriodIds = Activity::whereHas('assignment', function ($q) use ($enrollment, $courseSubjectId, $studentRotationGroupIds) {
                $q->where('section_id', $enrollment->section_id)
                    ->where('course_subject_id', $courseSubjectId)
                    ->whereIn('rotation_group_id', $studentRotationGroupIds)
                    ->where('is_active', true);
            })->active()->distinct()->pluck('period_id')->toArray();
        }

        if (empty($enrolledPeriodIds)) {
            $enrolledPeriodIds = PeriodResult::where('enrollment_id', $enrollment->id)
                ->where('course_subject_id', $courseSubjectId)
                ->whereIn('period_id', $periods->pluck('id'))
                ->pluck('period_id')
                ->toArray();
        }

        return !empty($enrolledPeriodIds);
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
