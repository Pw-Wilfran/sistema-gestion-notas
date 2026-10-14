<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\FinalResult;
use App\Models\GradingScale;
use App\Models\AcademicAssignment;
use App\Models\Section;
use Illuminate\Support\Collection;

class StudentSummaryService
{
    /**
     * Calcula el resumen de desempeño de un estudiante para un periodo o final.
     * Soporta contexto precalculado opcional para operaciones masivas.
     */
    public function make(Enrollment $enrollment, ?Period $period = null, array $context = []): object
    {
        if ($period) {
            return $this->calculatePeriodSummary($enrollment, $period, $context);
        }

        return $this->calculateFinalSummary($enrollment, $context);
    }

    protected function calculatePeriodSummary(Enrollment $enrollment, Period $period, array $context = []): object
    {
        $results = PeriodResult::where('enrollment_id', $enrollment->id)
            ->where('period_id', $period->id)
            ->get();

        $average = $results->avg('subject_average') ?? 0;
        
        $scale = GradingScale::where('grading_system_id', $enrollment->academicYear->grading_system_id)
            ->where('min_score', '<=', $average)
            ->where('max_score', '>=', $average)
            ->first();

        // Calcular o reutilizar promedios del grupo
        if (isset($context['group_average'])) {
            $groupAverage = (float) $context['group_average'];
        } else {
            $groupAverage = PeriodResult::where('period_id', $period->id)
                ->whereHas('enrollment', fn($q) => $q
                    ->where('section_id', $enrollment->section_id)
                    ->where('academic_year_id', $enrollment->academic_year_id)
                    ->where('status', 'ACTIVE')
                )
                ->avg('subject_average') ?? 0;
        }
            
        if (isset($context['group_performance'])) {
            $groupPerformance = $context['group_performance'];
        } else {
            $groupScale = GradingScale::where('grading_system_id', $enrollment->academicYear->grading_system_id)
                ->where('min_score', '<=', $groupAverage)
                ->where('max_score', '>=', $groupAverage)
                ->first();
            $groupPerformance = $groupScale?->name ?? 'N/A';
        }

        $totalStudents = isset($context['total_students'])
            ? (int) $context['total_students']
            : Enrollment::where('section_id', $enrollment->section_id)
                ->where('academic_year_id', $enrollment->academic_year_id)
                ->where('status', 'ACTIVE')
                ->count();

        // Resolver puesto del período en memoria
        if (isset($context['period_rankings'])) {
            $periodRankings = $context['period_rankings'];
        } else {
            $periodRankings = $this->calculateSectionPeriodRankings($enrollment->section_id, $period->id, $context);
        }
        $rankingPosition = $periodRankings[$enrollment->id] ?? null;

        $rankingTotal = isset($context['ranking_total'])
            ? (int) $context['ranking_total']
            : count(array_filter($periodRankings, fn($pos) => !is_null($pos)));

        return (object) [
            'average' => round($average, 2),
            'performance' => $scale?->name ?? 'N/A',
            'total_subjects' => $results->count(),
            'ranking_position' => $rankingPosition,
            'ranking_total' => $rankingTotal,
            'status' => null,
            'is_promoted' => null,
            'group_average' => round($groupAverage, 2),
            'group_performance' => $groupPerformance,
            'total_students' => $totalStudents
        ];
    }

    /**
     * Calcula en memoria el ranking de un período para todos los estudiantes de una sección.
     * Solo son elegibles los estudiantes que tengan calificaciones para exactamente todas
     * las asignaciones académicas que les corresponden en ese período.
     *
     * @param int $sectionId
     * @param int $periodId
     * @param array $context
     * @return array<int, ?int> Mapa [enrollment_id => position|null]
     */
    public function calculateSectionPeriodRankings(int $sectionId, int $periodId, array $context = []): array
    {
        // 1. Obtener matrículas con status = ACTIVE de la sección
        if (isset($context['enrollments']) && $context['enrollments'] instanceof Collection) {
            $enrollments = $context['enrollments']->where('status', 'ACTIVE');
        } else {
            $section = Section::select('id', 'academic_year_id')->find($sectionId);
            $enrollmentsQuery = Enrollment::where('section_id', $sectionId)
                ->where('status', 'ACTIVE');

            if ($section?->academic_year_id) {
                $enrollmentsQuery->where('academic_year_id', $section->academic_year_id);
            }

            $enrollments = $enrollmentsQuery->get();
        }

        if ($enrollments->isEmpty()) {
            return [];
        }

        $enrollments->loadMissing('student.user');
        $enrollmentsById = $enrollments->keyBy('id');

        $enrollmentIds = $enrollments->pluck('id')->all();

        // Obtener el período para evaluar elegibilidad de la matrícula
        $period = ($context['period'] ?? null) instanceof Period
            ? $context['period']
            : Period::find($periodId);

        // Filtrar únicamente las matrículas para las cuales el período aplicaba según fecha de matrícula
        $applicableEnrollments = $period
            ? $enrollments->filter(fn (Enrollment $enr) => $enr->wasEnrolledInPeriod($period))
            : $enrollments;

        if ($applicableEnrollments->isEmpty()) {
            $rankings = [];
            foreach ($enrollmentIds as $id) {
                $rankings[$id] = null;
            }
            return $rankings;
        }

        $applicableEnrollmentIds = $applicableEnrollments->pluck('id')->all();

        // 2. Obtener asignaciones académicas activas de la sección
        if (isset($context['section_assignments']) && $context['section_assignments'] instanceof Collection) {
            $assignments = $context['section_assignments']->flatten();
        } else {
            $section ??= Section::select('id', 'academic_year_id')->find($sectionId);
            $assignmentsQuery = AcademicAssignment::where('section_id', $sectionId)
                ->where('is_active', true);

            if ($section?->academic_year_id) {
                $assignmentsQuery->where('academic_year_id', $section->academic_year_id);
            }

            $assignments = $assignmentsQuery->get();
        }

        if ($assignments->isEmpty()) {
            $rankings = [];
            foreach ($enrollmentIds as $id) {
                $rankings[$id] = null;
            }
            return $rankings;
        }

        // 3. Construir mapa de asignaturas esperadas por matrícula aplicable
        $expectedMap = [];
        foreach ($applicableEnrollmentIds as $id) {
            $expectedMap[$id] = [];
        }

        foreach ($assignments as $assignment) {
            // Asignación regular: aplica a todas las matrículas aplicables de la sección
            if (!$assignment->isRotationSubject() && !$assignment->rotation_group_id) {
                foreach ($applicableEnrollmentIds as $enrId) {
                    $expectedMap[$enrId][] = $assignment->course_subject_id;
                }
            } else {
                // Asignación rotativa: delegar a getEnrollments($periodId)
                $targetIds = $assignment->getEnrollments($periodId)->pluck('id')->all();
                foreach ($targetIds as $enrId) {
                    if (isset($expectedMap[$enrId])) {
                        $expectedMap[$enrId][] = $assignment->course_subject_id;
                    }
                }
            }
        }

        // 4. Cargar PeriodResult de los estudiantes aplicables en ese período
        $periodResults = PeriodResult::whereIn('enrollment_id', $applicableEnrollmentIds)
            ->where('period_id', $periodId)
            ->get(['enrollment_id', 'course_subject_id', 'subject_average'])
            ->groupBy('enrollment_id');

        // 5. Comparación por identidad estricta de course_subject_id
        $completeStudents = [];
        $rankings = [];
        foreach ($enrollmentIds as $id) {
            $rankings[$id] = null;
        }

        foreach ($applicableEnrollmentIds as $enrId) {
            $expectedSubjects = array_values(array_unique($expectedMap[$enrId]));
            sort($expectedSubjects);

            $studentResults = $periodResults->get($enrId, collect());
            $evaluatedSubjects = $studentResults->pluck('course_subject_id')->unique()->all();
            sort($evaluatedSubjects);

            $isComplete = !empty($expectedSubjects)
                && (count($expectedSubjects) === count($evaluatedSubjects))
                && ($expectedSubjects === $evaluatedSubjects);

            if ($isComplete) {
                $avg = round($studentResults->avg('subject_average'), 2);
                $enr = $enrollmentsById->get($enrId);
                $user = $enr?->student?->user;
                $completeStudents[] = [
                    'enrollment_id' => $enrId,
                    'average'       => $avg,
                    'last_name'     => (string) ($user?->last_name ?? ''),
                    'first_name'    => (string) ($user?->first_name ?? ''),
                ];
            } else {
                $rankings[$enrId] = null;
            }
        }

        // Regla académica: Un ranking de período solamente existe y se publica cuando el 100%
        // de las matrículas aplicables de la sección tienen completos todos sus resultados esperados.
        if (count($completeStudents) < count($applicableEnrollmentIds)) {
            return collect($enrollmentIds)
                ->mapWithKeys(fn ($enrollmentId) => [$enrollmentId => null])
                ->all();
        }

        // 6. Asignación determinista de puestos únicos sobre los estudiantes completos
        $sorted = collect($completeStudents)->sort(function ($a, $b) {
            // Criterio 1: Promedio descendente
            if ($a['average'] != $b['average']) {
                return ($a['average'] < $b['average']) ? 1 : -1;
            }

            // Criterio 2: Apellidos ascendente
            $cmpLast = strcasecmp($a['last_name'], $b['last_name']);
            if ($cmpLast !== 0) {
                return $cmpLast;
            }

            // Criterio 3: Nombres ascendente
            $cmpFirst = strcasecmp($a['first_name'], $b['first_name']);
            if ($cmpFirst !== 0) {
                return $cmpFirst;
            }

            // Criterio 4: Identificador estable de matrícula ascendente
            return $a['enrollment_id'] <=> $b['enrollment_id'];
        })->values();

        foreach ($sorted as $index => $item) {
            $rankings[$item['enrollment_id']] = $index + 1;
        }

        return $rankings;
    }

    protected function calculateFinalSummary(Enrollment $enrollment, array $context = []): object
    {
        $finalResult = FinalResult::where('enrollment_id', $enrollment->id)->first();

        // Calcular o reutilizar promedios del grupo
        if (isset($context['group_average'])) {
            $groupAverage = (float) $context['group_average'];
        } else {
            $groupAverage = FinalResult::whereHas('enrollment', fn($q) => $q->where('section_id', $enrollment->section_id)
                ->where('academic_year_id', $enrollment->academic_year_id)
                ->where('status', 'ACTIVE'))
                ->avg('final_average') ?? 0;
        }
            
        if (isset($context['group_performance'])) {
            $groupPerformance = $context['group_performance'];
        } else {
            $groupScale = GradingScale::where('grading_system_id', $enrollment->academicYear->grading_system_id)
                ->where('min_score', '<=', $groupAverage)
                ->where('max_score', '>=', $groupAverage)
                ->first();
            $groupPerformance = $groupScale?->name ?? 'N/A';
        }

        $totalStudents = isset($context['total_students'])
            ? (int) $context['total_students']
            : Enrollment::where('section_id', $enrollment->section_id)
                ->where('academic_year_id', $enrollment->academic_year_id)
                ->where('status', 'ACTIVE')
                ->count();

        // Calcular el próximo grado si es promovido
        $nextGradeName = 'No aplica';
        if ($finalResult?->is_promoted) {
            if (isset($context['next_grade_name'])) {
                $nextGradeName = $context['next_grade_name'];
            } else {
                $currentLevel = $enrollment->section->course->level;
                if (is_numeric($currentLevel)) {
                    // B-004: La resolución del siguiente grado debe respetar estrictamente el tenant
                    $nextCourse = \App\Models\Course::where('institution_id', $enrollment->institution_id)
                        ->where('level', $currentLevel + 1)
                        ->first();
                    $nextGradeName = $nextCourse ? strtoupper($nextCourse->name) : 'EGRESADO / GRADUADO';
                } else {
                    $nextGradeName = 'PROMOVIDO AL SIGUIENTE GRADO';
                }
            }
        }

        return (object) [
            'average' => round($finalResult?->final_average ?? 0, 2),
            'performance' => $finalResult?->gradingScale?->name ?? 'N/A',
            'total_subjects' => $enrollment->finalSubjectResults()->count(),
            'ranking_position' => $finalResult?->ranking_position,
            'ranking_total' => null,
            'status' => $finalResult?->final_status,
            'is_promoted' => $finalResult?->is_promoted ?? false,
            'group_average' => round($groupAverage, 2),
            'group_performance' => $groupPerformance,
            'total_students' => $totalStudents,
            'next_grade_name' => $nextGradeName
        ];
    }
}

