<?php

namespace App\Services;

use App\Models\FinalSubjectResult;
use App\Models\PeriodResult;
use App\Models\Enrollment;
use App\Models\CourseSubject;
use App\Models\GradingScale;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Exception;
use Illuminate\Validation\ValidationException;

class FinalSubjectResultService
{
    protected GradeCalculationService $calculationService;

    public function __construct(GradeCalculationService $calculationService)
    {
        $this->calculationService = $calculationService;
    }

    /**
     * Calcula y guarda el resultado final anual de una materia para un estudiante.
     * @param int $enrollmentId
     * @param int $courseSubjectId
     * @return FinalSubjectResult|null
     * @throws ValidationException|Exception
     */
    public function calculateForStudentAndSubject(int $enrollmentId, int $courseSubjectId): ?FinalSubjectResult
    {
        return DB::transaction(function () use ($enrollmentId, $courseSubjectId) {
            $enrollment = Enrollment::with(['section.academicYear.gradingSystem', 'student.user'])->findOrFail($enrollmentId);
            $courseSubject = CourseSubject::with('subject')->findOrFail($courseSubjectId);
            $academicYear = $enrollment->section->academicYear;
            $gradingSystem = $academicYear->gradingSystem;

            // Regla 15: Validaciones previas
            $this->validatePrerequisites($enrollment, $courseSubject, $academicYear);

            // Regla 2: Obtener todos los periodos del año académico y validar que existan y estén cerrados
            $periods = Period::where('academic_year_id', $academicYear->id)
                ->where('is_active', true)
                ->orderBy('number')
                ->get();

            if ($periods->isEmpty()) {
                throw ValidationException::withMessages([
                    'course_subject_id' => 'No hay periodos configurados para este año académico.'
                ]);
            }

            // Determinar si la materia es rotativa para este estudiante/sección
            $studentRotationGroupIds = \App\Models\EnrollmentRotationGroup::where('enrollment_id', $enrollmentId)
                ->where('is_active', true)
                ->pluck('rotation_group_id');

            $isRotationSubject = \App\Models\RotationGroupSubject::where('course_subject_id', $courseSubjectId)
                ->whereHas('rotationGroup', function ($q) use ($enrollment) {
                    $q->where('section_id', $enrollment->section_id);
                })
                ->exists();

            $studentInRotationGroup = \App\Models\RotationGroupSubject::whereIn('rotation_group_id', $studentRotationGroupIds)
                ->where('course_subject_id', $courseSubjectId)
                ->exists();

            $hasRotationEnrollment = \App\Models\EnrollmentSubject::where('enrollment_id', $enrollmentId)
                ->where('course_subject_id', $courseSubjectId)
                ->where('type', 'ROTATION')
                ->where('is_active', true)
                ->exists();

            $isRotation = $isRotationSubject && ($studentInRotationGroup || $hasRotationEnrollment);

            $periodResults = collect();

            if ($isRotation) {
                // Períodos donde el estudiante estuvo inscrito o programado para esta rotación
                $enrolledPeriodIds = \App\Models\EnrollmentSubject::where('enrollment_id', $enrollmentId)
                    ->where('course_subject_id', $courseSubjectId)
                    ->where('type', 'ROTATION')
                    ->where('is_active', true)
                    ->whereNotNull('period_id')
                    ->pluck('period_id')
                    ->toArray();

                // Si no hay EnrollmentSubject explícito por período, buscar períodos donde hubo asignaciones/actividades del grupo
                if (empty($enrolledPeriodIds) && $studentRotationGroupIds->isNotEmpty()) {
                    $enrolledPeriodIds = \App\Models\Activity::whereHas('assignment', function ($q) use ($enrollment, $courseSubjectId, $studentRotationGroupIds) {
                        $q->where('section_id', $enrollment->section_id)
                          ->where('course_subject_id', $courseSubjectId)
                          ->whereIn('rotation_group_id', $studentRotationGroupIds)
                          ->where('is_active', true);
                    })->active()->distinct()->pluck('period_id')->toArray();
                }

                // Si aún está vacío, comprobar si existen PeriodResults generados
                if (empty($enrolledPeriodIds)) {
                    $enrolledPeriodIds = PeriodResult::where('enrollment_id', $enrollmentId)
                        ->where('course_subject_id', $courseSubjectId)
                        ->whereIn('period_id', $periods->pluck('id'))
                        ->pluck('period_id')
                        ->toArray();
                }

                // Si el estudiante nunca cursó ni fue programado para esta materia rotativa, no se genera resultado
                if (empty($enrolledPeriodIds)) {
                    return null;
                }

                // Validar que existan resultados para TODOS los períodos donde el estudiante efectivamente cursó la rotación
                $targetPeriods = $periods->whereIn('id', $enrolledPeriodIds);
                $periodResultsMap = PeriodResult::where('enrollment_id', $enrollmentId)
                    ->where('course_subject_id', $courseSubjectId)
                    ->whereIn('period_id', $targetPeriods->pluck('id'))
                    ->with('period')
                    ->get()
                    ->keyBy('period_id');

                foreach ($targetPeriods as $period) {
                    $periodResult = $periodResultsMap->get($period->id);

                    if (!$periodResult) {
                        throw ValidationException::withMessages([
                            'course_subject_id' => "No existe resultado de periodo para el periodo {$period->name} en la materia de rotación."
                        ]);
                    }

                    $periodResults->push($periodResult);
                }
            } else {
                // Materia regular: debe tener resultado únicamente en los periodos aplicables según fecha de matrícula
                $applicablePeriods = $periods->filter(fn (Period $period) => $enrollment->wasEnrolledInPeriod($period));

                if ($applicablePeriods->isEmpty()) {
                    throw ValidationException::withMessages([
                        'course_subject_id' => 'No hay periodos aplicables para esta matrícula en este año académico.'
                    ]);
                }

                $periodResultsMap = PeriodResult::where('enrollment_id', $enrollmentId)
                    ->where('course_subject_id', $courseSubjectId)
                    ->whereIn('period_id', $applicablePeriods->pluck('id'))
                    ->with('period')
                    ->get()
                    ->keyBy('period_id');

                foreach ($applicablePeriods as $period) {
                    $periodResult = $periodResultsMap->get($period->id);

                    if (!$periodResult) {
                        throw ValidationException::withMessages([
                            'course_subject_id' => "No existe resultado de periodo para el periodo {$period->name}."
                        ]);
                    }

                    $periodResults->push($periodResult);
                }
            }

            // Obtener datos antiguos para auditoría
            $oldResult = FinalSubjectResult::where('enrollment_id', $enrollmentId)
                ->where('course_subject_id', $courseSubjectId)
                ->first();
            $oldData = $oldResult ? $oldResult->toArray() : null;

            // Regla 5: Calcular promedio final anual (ponderado por period.percentage)
            $finalAverage = $this->calculationService->calculateFinalSubjectAverage($periodResults);

            // Regla 6: Contar periodos perdidos
            $periodsFailed = $periodResults->where('approval_status', 'FAILED')->count();

            // Regla 7: Determinar aprobación usando la escala institucional (GradingSystem)
            $passingScore = (float) ($gradingSystem?->passing_score ?? $courseSubject->passing_score ?? 3.0);
            $isFailed = $finalAverage < $passingScore;
            $approvalStatus = $isFailed ? 'FAILED' : 'APPROVED';

            // Regla 8: Calcular desempeño final usando GRADING_SCALE
            $scale = GradingScale::where('grading_system_id', $gradingSystem->id)
                ->where('min_score', '<=', $finalAverage)
                ->where('max_score', '>=', $finalAverage)
                ->first();

            // Guardar o actualizar el registro (sin ranking aún)
            $finalSubjectResult = FinalSubjectResult::updateOrCreate(
                [
                    'enrollment_id'     => $enrollmentId,
                    'course_subject_id' => $courseSubjectId,
                ],
                [
                    'institution_id'   => $enrollment->institution_id,
                    'grading_scale_id' => $scale?->id,
                    'final_average'    => round($finalAverage, $gradingSystem->decimal_places ?? 2),
                    'approval_status'  => $approvalStatus,
                    'periods_failed'   => $periodsFailed,
                    'is_failed'        => $isFailed,
                ]
            );

            // Regla 13: Registrar auditoría
            $this->logAudit(
                $enrollment->student->user_id ?? 1,
                $finalSubjectResult,
                $oldData,
                $finalSubjectResult->toArray()
            );

            return $finalSubjectResult;
        });
    }

    /**
     * Calcula los resultados finales para todas las materias de un estudiante.
     * @param int $enrollmentId
     * @return array Results and errors
     * @throws Exception
     */
    public function calculateAllForStudent(int $enrollmentId, bool $calculateRankings = true, ?\Illuminate\Support\Collection $sectionAssignedSubjectIds = null): array
    {
        $enrollment = Enrollment::with('section.academicYear')->findOrFail($enrollmentId);
        $academicYear = $enrollment->section->academicYear;

        // Obtener las CourseSubject asignadas a la sección, matriculadas o con resultados de período
        $assignedSubjectIds = $sectionAssignedSubjectIds ?? \App\Models\AcademicAssignment::where('section_id', $enrollment->section_id)
            ->where('is_active', true)
            ->pluck('course_subject_id');

        if ($assignedSubjectIds->isNotEmpty()) {
            $rotationSubjectIds = \App\Models\EnrollmentSubject::where('enrollment_id', $enrollment->id)
                ->where('type', 'ROTATION')
                ->where('is_active', true)
                ->pluck('course_subject_id');

            $periodResultSubjectIds = PeriodResult::where('enrollment_id', $enrollment->id)
                ->pluck('course_subject_id');

            $allRelevantSubjectIds = $assignedSubjectIds
                ->concat($rotationSubjectIds)
                ->concat($periodResultSubjectIds)
                ->unique()
                ->filter();

            $courseSubjects = CourseSubject::where('course_id', $enrollment->section->course_id)
                ->whereIn('id', $allRelevantSubjectIds)
                ->active()
                ->get();
        } else {
            // Fallback para entornos/tests sin asignaciones explícitas en la sección
            $courseSubjects = CourseSubject::where('course_id', $enrollment->section->course_id)
                ->active()
                ->get();
        }

        $results = [];
        $errors = [];

        foreach ($courseSubjects as $cs) {
            try {
                $res = $this->calculateForStudentAndSubject($enrollmentId, $cs->id);
                if ($res !== null) {
                    $results[] = $res;
                }
            } catch (Exception $e) {
                $errors[$cs->id] = $e->getMessage();
            }
        }

        // Si se solicita, calcular rankings para cada materia en la sección (para cálculos individuales)
        if ($calculateRankings) {
            foreach ($courseSubjects as $cs) {
                try {
                    $this->calculateRankingForSubjectInSection($enrollment->section_id, $cs->id);
                } catch (Exception $e) {
                    // Just log ranking errors
                }
            }
        }

        return ['results' => $results, 'errors' => $errors];
    }

    /**
     * Calcula los resultados finales para toda una sección (grupo).
     * @param int $sectionId
     * @return void
     */
    public function calculateForSection(int $sectionId): void
    {
        $section = \App\Models\Section::findOrFail($sectionId);
        $enrollments = Enrollment::where('section_id', $sectionId)->active()->get();

        $assignedSubjectIds = \App\Models\AcademicAssignment::where('section_id', $sectionId)
            ->where('is_active', true)
            ->pluck('course_subject_id');

        // 1. Calcular resultados de materias para todos los estudiantes sin recalcular ranking en cada iteración
        foreach ($enrollments as $enrollment) {
            $this->calculateAllForStudent($enrollment->id, calculateRankings: false, sectionAssignedSubjectIds: $assignedSubjectIds);
        }

        // 2. Calcular rankings una sola vez por cada materia del curso de la sección
        $courseSubjects = CourseSubject::where('course_id', $section->course_id)
            ->active()
            ->get();

        foreach ($courseSubjects as $cs) {
            try {
                $this->calculateRankingForSubjectInSection($sectionId, $cs->id);
            } catch (Exception $e) {
                // Just log ranking errors
            }
        }
    }

    /**
     * Calcula los resultados finales para todo un año académico.
     * @param int $academicYearId
     * @return void
     */
    public function calculateForAcademicYear(int $academicYearId): void
    {
        $academicYear = AcademicYear::with('sections')->findOrFail($academicYearId);

        foreach ($academicYear->sections as $section) {
            $this->calculateForSection($section->id);
        }
    }

    /**
     * Calcula el ranking por materia en una sección.
     * @param int $sectionId
     * @param int $courseSubjectId
     * @return void
     */
    protected function calculateRankingForSubjectInSection(int $sectionId, int $courseSubjectId): void
    {
        // Obtener todos los FinalSubjectResult para esta materia y sección, ordenados por promedio descendente
        $results = FinalSubjectResult::where('course_subject_id', $courseSubjectId)
            ->whereHas('enrollment', function ($q) use ($sectionId) {
                $q->where('section_id', $sectionId);
            })
            ->orderBy('final_average', 'desc')
            ->orderBy('id', 'asc')
            ->get();

        // Asignar posiciones de ranking
        $position = 1;
        $previousAverage = null;
        $sameRankCount = 0;

        foreach ($results as $index => $result) {
            if ($previousAverage !== null && $result->final_average < $previousAverage) {
                $position = $index + 1;
                $sameRankCount = 0;
            }

            // Evitar UPDATE si la posición no ha cambiado
            if ($result->ranking_position !== $position) {
                $result->update(['ranking_position' => $position]);
            }

            $previousAverage = $result->final_average;
        }
    }

    /**
     * Valida los prerequisitos antes de calcular.
     * @param Enrollment $enrollment
     * @param CourseSubject $courseSubject
     * @param AcademicYear $academicYear
     * @return void
     * @throws ValidationException
     */
    protected function validatePrerequisites(Enrollment $enrollment, CourseSubject $courseSubject, AcademicYear $academicYear): void
    {
        // Validar matrícula activa
        if (!$enrollment->is_active) {
            throw ValidationException::withMessages([
                'enrollment_id' => 'La matrícula no está activa.'
            ]);
        }

        // Validar materia activa
        if (!$courseSubject->is_active) {
            throw ValidationException::withMessages([
                'course_subject_id' => 'La materia no está activa.'
            ]);
        }

        // Validar que el año académico tenga un sistema de calificación
        if (!$academicYear->gradingSystem) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'No hay sistema de calificación configurado para este año académico.'
            ]);
        }

        // Validar que todos los periodos del año académico estén cerrados
        $openPeriods = Period::where('academic_year_id', $academicYear->id)
            ->where('is_active', true)
            ->where('status', '!=', 'CLOSED')
            ->exists();

        if ($openPeriods) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'Hay periodos activos que no están cerrados.'
            ]);
        }

        // Validar que la CourseSubject pertenece al mismo curso que la sección de la matrícula
        if ($courseSubject->course_id !== $enrollment->section->course_id) {
            throw ValidationException::withMessages([
                'course_subject_id' => 'La materia no pertenece al curso de la matrícula.'
            ]);
        }
    }

    /**
     * Registra una auditoría.
     * @param int $userId
     * @param FinalSubjectResult $finalSubjectResult
     * @param array|null $oldData
     * @param array $newData
     * @return void
     */
    protected function logAudit(int $userId, FinalSubjectResult $finalSubjectResult, ?array $oldData, array $newData): void
    {
        Audit::create([
            'user_id'        => $userId,
            'affected_table' => 'final_subject_results',
            'action'         => $oldData ? 'UPDATED' : 'CREATED',
            'old_data'       => $oldData,
            'new_data'       => $newData,
            'created_at'     => now(),
            'ip_address'     => Request::ip(),
        ]);
    }
}
