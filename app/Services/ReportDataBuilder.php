<?php

namespace App\Services;

use App\DTOs\ReportCardData;
use App\DTOs\SubjectReportRow;
use App\Enums\AcademicStage;
use App\Enums\AttendanceStatus;
use App\Enums\ReportType;
use App\Enums\SectionShift;
use App\Models\AcademicAssignment;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
use App\Models\FinalSubjectResult;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\ReportObservation;
use App\Models\RotationGroup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ReportDataBuilder
{
    public function __construct(
        protected StudentSummaryService $summaryService,
        protected ?DisciplineService $disciplineService = null
    ) {
        $this->disciplineService ??= app(DisciplineService::class);
    }

    /**
     * Construye el DTO de datos para el boletín.
     * Soporta carga masiva si se pasan colecciones de datos pre-cargados (opcional para optimización).
     */
    public function buildReportData(
        Enrollment $enrollment,
        ?Period $period = null,
        ReportType $type = ReportType::PERIOD,
        array $preloadedData = []
    ): ReportCardData {
        // B-003: La institución debe provenir exclusivamente de la matrícula o año lectivo del tenant
        $institution = $preloadedData['institution']
            ?? $enrollment->institution
            ?? $enrollment->academicYear?->institution
            ?? ($enrollment->institution_id ? Institution::find($enrollment->institution_id) : null);

        if (! $institution) {
            throw new \DomainException("No se pudo determinar la institución para la matrícula ID: {$enrollment->id}.");
        }
        $academicYear = $enrollment->academicYear;
        $gradingSystem = $academicYear?->gradingSystem ?? $institution->gradingSystem;

        // 1. Determinar periodos a mostrar
        $periods = $this->getPeriodsForReport($academicYear, $type, $period, $preloadedData);

        // 2. Obtener resultados y estructurar filas
        $subjects = $this->buildSubjectRows($enrollment, $type, $period, $preloadedData, $periods, $gradingSystem);

        // 3. Obtener resumen (usando el nuevo servicio)
        $summary = $this->summaryService->make($enrollment, $type->isPeriod() ? $period : null, $preloadedData['summary_context'] ?? []);

        // H-BOL-05 & H-BOL-ROT: Sincronizar el conteo de asignaturas con las materias estructuradas para el reporte
        $summary->total_subjects = $subjects->count();

        // 4. Observación general
        $generalObservation = $this->getGeneralObservation($enrollment, $type, $period, $preloadedData);

        // 5. Preparar Logo (Base64 recomendado para PDFs)
        $logoBase64 = $preloadedData['logo_url'] ?? null;
        if (! $logoBase64 && ! empty($institution->logo_url)) {
            $cacheKey = 'institution_logo_base64_'.md5($institution->logo_url);

            $logoBase64 = Cache::remember($cacheKey, now()->addHours(24), function () use ($institution) {
                try {
                    $response = Http::timeout(5)->get($institution->logo_url);
                    if ($response->successful()) {
                        $mimeType = $response->header('Content-Type') ?? 'image/jpeg';

                        return 'data:'.$mimeType.';base64,'.base64_encode($response->body());
                    }
                } catch (\Exception $e) {
                    // Si falla la descarga, retorna null
                }

                return null;
            });
        }

        // Resolver programa académico según prioridad:
        // 1. Programa específico de la sección si tiene un valor real (no vacío).
        // 2. Etapa académica del curso (AcademicStage::label()).
        // 3. Null si no existe ninguna de las dos fuentes.
        $course = $enrollment->section?->course;
        $academicStage = $course?->academic_stage;
        $stageLabel = $academicStage instanceof AcademicStage
            ? $academicStage->label()
            : (AcademicStage::tryFrom((string) $academicStage)?->label() ?? (is_string($academicStage) && trim($academicStage) !== '' ? $academicStage : null));

        $rawSectionProgram = $enrollment->section?->academic_program;
        $academicProgram = (is_string($rawSectionProgram) && trim($rawSectionProgram) !== '')
            ? $rawSectionProgram
            : $stageLabel;

        return new ReportCardData(
            reportType: $type,
            institution: (object) [
                'name' => $institution->name,
                'dane_code' => $institution->dane_code ?? null,
                'icfes_code' => $institution->icfes_code ?? null,
                'nit' => $institution->nit ?? null,
                'address' => $institution->address ?? null,
                'department' => $institution->department ?? null,
                'city' => $institution->city ?? null,
                'district' => $institution->district ?? null,
                'phone' => $institution->phone ?? null,
                'email' => $institution->email ?? null,
                'rector_name' => $institution->rector_name ?? null,
                'resolution' => $institution->resolution ?? null,
            ],
            student: (object) [
                'full_name' => $enrollment->student->user->full_name,
                'document' => $enrollment->student->document,
                'list_number' => $enrollment->list_number,
            ],
            section: (object) [
                'name' => $enrollment->section->name,
                'course_name' => $enrollment->section->course->name,
                'shift' => $enrollment->section->shift instanceof SectionShift
                    ? $enrollment->section->shift->label()
                    : (SectionShift::tryFrom((string) $enrollment->section->shift)?->label() ?? $enrollment->section->shift),
                'director_name' => $enrollment->section->directorTeacher?->user?->full_name ?? 'N/A',
                'academic_program' => $academicProgram,
            ],
            academicYear: (object) [
                'year' => $academicYear->year,
            ],
            periods: $periods->map(fn ($p) => (object) ['id' => $p->id, 'name' => $p->name]),
            subjects: $subjects,
            summary: $summary,
            gradingScales: $gradingSystem->gradingScales
                ->sortByDesc(fn ($s) => (float) $s->min_score)
                ->values()
                ->map(fn ($s) => (object) [
                    'name' => $s->name,
                    'min_score' => $s->min_score,
                    'max_score' => $s->max_score,
                ]),
            generalObservation: $generalObservation,
            logoBase64: $logoBase64,
            signatures: [], // Implementar según necesidad
            discipline: $this->buildDisciplineRow($enrollment, $type, $period, $periods)
        );
    }

    protected function getPeriodsForReport(object $academicYear, ReportType $type, ?Period $period, array $preloadedData = []): Collection
    {
        if (isset($preloadedData['periods']) && $preloadedData['periods'] instanceof Collection) {
            $periods = $preloadedData['periods'];
            if ($type->isPeriod() && $period) {
                return $periods->where('number', '<=', $period->number)->sortBy('number')->values();
            }

            return $periods->sortBy('number')->values();
        }

        $query = Period::where('academic_year_id', $academicYear->id)
            ->orderBy('number');

        if ($type->isPeriod() && $period) {
            $query->where('number', '<=', $period->number);
        }

        return $query->get();
    }

    protected function buildSubjectRows(
        Enrollment $enrollment,
        ReportType $type,
        ?Period $period,
        array $preloadedData,
        ?Collection $reportPeriods = null,
        ?GradingSystem $gradingSystem = null
    ): Collection {
        if ($reportPeriods === null) {
            if (isset($preloadedData['periods']) && $preloadedData['periods'] instanceof Collection) {
                $reportPeriods = $preloadedData['periods'];
                if ($type->isPeriod() && $period) {
                    $reportPeriods = $reportPeriods->where('number', '<=', $period->number)->sortBy('number')->values();
                } else {
                    $reportPeriods = $reportPeriods->sortBy('number')->values();
                }
            } else {
                $periodsQuery = Period::where('academic_year_id', $enrollment->academic_year_id)->orderBy('number');
                if ($type->isPeriod() && $period) {
                    $periodsQuery->where('number', '<=', $period->number);
                }
                $reportPeriods = $periodsQuery->get();
            }
        }

        $relevantPeriodIds = $reportPeriods->pluck('id');
        $gradingSystem ??= $enrollment->academicYear?->gradingSystem ?? $enrollment->institution?->gradingSystem;

        // F-007: Cargar asignaciones de la sección del estudiante para resolver docente y asistencias contextuales
        $studentRotationGroupIds = EnrollmentRotationGroup::where('enrollment_id', $enrollment->id)
            ->where('is_active', true)
            ->pluck('rotation_group_id');

        $rotationGroups = $studentRotationGroupIds->isNotEmpty()
            ? RotationGroup::whereIn('id', $studentRotationGroupIds)
                ->where('is_active', true)
                ->with([
                    'rotationGroupSubjects' => function ($q) {
                        $q->where('is_active', true)
                            ->with('courseSubject.subject')
                            ->orderBy('rotation_order', 'asc');
                    },
                ])
                ->get()
            : collect();

        $allRotationCourseSubjectIds = $rotationGroups->flatMap(function ($rg) {
            return $rg->rotationGroupSubjects->pluck('course_subject_id');
        })->unique()->values();

        $sectionAssignments = $preloadedData['section_assignments'] ?? AcademicAssignment::where('academic_year_id', $enrollment->academic_year_id)
            ->where('section_id', $enrollment->section_id)
            ->where('is_active', true)
            ->with(['teacher.user', 'courseSubject.subject'])
            ->get()
            ->groupBy('course_subject_id');

        // F-003: Obtener resultados base (materias a mostrar) según el tipo
        if ($type->isPeriod()) {
            // Obtener todas las materias con resultado en los períodos relevantes hasta la fecha
            $allRelevantResults = PeriodResult::with(['courseSubject.subject', 'gradingScale'])
                ->where('enrollment_id', $enrollment->id)
                ->whereIn('period_id', $relevantPeriodIds)
                ->get();

            // Mapa de resultados existentes agrupados por materia
            $existingResultsBySubject = $allRelevantResults->groupBy('course_subject_id')->map(function ($results) use ($period) {
                return $results->firstWhere('period_id', $period?->id) ?? $results->sortByDesc('period_id')->first();
            });

            // H-BOL-04: Determinar materias esperadas para el estudiante en el período
            $expectedSubjectsMap = collect();

            if (! $period || $enrollment->wasEnrolledInPeriod($period)) {
                $allAssignments = ($sectionAssignments instanceof Collection)
                    ? $sectionAssignments->flatten()
                    : collect($sectionAssignments)->flatten();

                foreach ($allAssignments as $assignment) {
                    if (! $assignment->is_active) {
                        continue;
                    }

                    $assignment->loadMissing(['courseSubject.subject', 'teacher.user']);
                    $cs = $assignment->courseSubject;
                    if (! $cs || ! $cs->is_active) {
                        continue;
                    }

                    // Aislamiento: asegurar que la materia pertenece al curso de la sección del estudiante
                    if ($enrollment->section?->course_id && $cs->course_id !== $enrollment->section->course_id) {
                        continue;
                    }

                    $applies = false;
                    if (! $assignment->isRotationSubject() && ! $assignment->rotation_group_id) {
                        // Materia regular: aplica a todas las matrículas activas de la sección
                        $applies = true;
                    } else {
                        // Materia de rotación: incluir únicamente si corresponde a la matrícula en el período consultado
                        if ($period) {
                            $targetEnrollmentIds = $assignment->getEnrollments($period->id)->pluck('id');
                            if ($targetEnrollmentIds->contains($enrollment->id)) {
                                $applies = true;
                            }
                        }
                    }

                    if ($applies && ! $expectedSubjectsMap->has($cs->id)) {
                        $expectedSubjectsMap->put($cs->id, $cs);
                    }
                }
            }

            // Combinar materias esperadas y resultados existentes sin duplicados
            $allSubjectIds = $expectedSubjectsMap->keys()->concat($existingResultsBySubject->keys())->unique()->values();

            $baseResults = $allSubjectIds->map(function ($csId) use ($existingResultsBySubject, $expectedSubjectsMap) {
                if ($existingResultsBySubject->has($csId)) {
                    return $existingResultsBySubject->get($csId);
                }

                $cs = $expectedSubjectsMap->get($csId);

                return (object) [
                    'courseSubject' => $cs,
                    'course_subject_id' => $cs->id,
                    'gradingScale' => null,
                ];
            });
        } else {
            $baseResults = FinalSubjectResult::with(['courseSubject.subject', 'gradingScale'])
                ->where('enrollment_id', $enrollment->id)
                ->get();
        }

        // Cargar inasistencias injustificadas (acumuladas) y observaciones de forma eficiente
        $attendances = Attendance::where('enrollment_id', $enrollment->id)
            ->whereIn('period_id', $relevantPeriodIds)
            ->where('status', AttendanceStatus::ABSENT)
            ->get()
            ->groupBy('assignment_id');

        $observations = ReportObservation::where('enrollment_id', $enrollment->id)
            ->when($type->isPeriod(), fn ($q) => $q->where('period_id', $period->id))
            ->whereNotNull('course_subject_id')
            ->get()
            ->keyBy('course_subject_id');

        // Necesitamos los PeriodResult de los periodos relevantes para llenar las columnas
        $allPeriodResults = PeriodResult::where('enrollment_id', $enrollment->id)
            ->whereIn('period_id', $relevantPeriodIds)
            ->get()
            ->groupBy('course_subject_id');

        // Separar materias regulares (excluyendo materias de rotación asignadas al estudiante)
        $regularBaseResults = $baseResults->reject(function ($result) use ($allRotationCourseSubjectIds) {
            return $allRotationCourseSubjectIds->contains($result->course_subject_id);
        });

        $regularRows = $regularBaseResults->map(function ($result) use ($type, $attendances, $observations, $allPeriodResults, $sectionAssignments, $studentRotationGroupIds) {
            $courseSubject = $result->courseSubject;
            $subjectAssignments = $sectionAssignments->get($courseSubject->id, collect());

            // Priorizar la asignación del grupo de rotación del estudiante, la general de la sección, o la asignación activa de la materia
            $assignment = $subjectAssignments->first(function ($a) use ($studentRotationGroupIds) {
                return $a->rotation_group_id && $studentRotationGroupIds->contains($a->rotation_group_id);
            }) ?? $subjectAssignments->firstWhere('rotation_group_id', null) ?? $subjectAssignments->first();

            $scores = [];
            $coursePeriodResults = $allPeriodResults->get($result->course_subject_id, collect());
            foreach ($coursePeriodResults as $pr) {
                $scores[$pr->period_id] = $pr->subject_average;
            }

            return new SubjectReportRow(
                subjectId: $courseSubject->subject_id ?? $courseSubject->id,
                subjectName: $courseSubject->subject?->name ?? 'Asignatura',
                teacherName: $assignment?->teacher?->user?->full_name ?? 'N/A',
                scores: $scores,
                finalScore: $type->isFinal() ? $result->final_average : null,
                absences: isset($attendances[$assignment?->id]) ? $attendances[$assignment->id]->count() : 0,
                observation: $observations[$courseSubject->id]->observation ?? '',
                performanceLevel: $result->gradingScale?->name
            );
        });

        // Construir filas agrupadas para los grupos de rotación del estudiante
        $rotationRows = collect();

        foreach ($rotationGroups as $rg) {
            $groupSubjects = $rg->rotationGroupSubjects;
            if ($groupSubjects->isEmpty()) {
                continue;
            }

            $groupCourseSubjectIds = $groupSubjects->pluck('course_subject_id');

            // En reporte de período: incluir la rotación solo si el estudiante cursó o tiene resultados en los períodos relevantes
            if ($type->isPeriod()) {
                $hasEnrolledInReport = EnrollmentSubject::where('enrollment_id', $enrollment->id)
                    ->whereIn('period_id', $relevantPeriodIds)
                    ->where('type', 'ROTATION')
                    ->where('status', 'ENROLLED')
                    ->where('is_active', true)
                    ->whereIn('course_subject_id', $groupCourseSubjectIds)
                    ->exists();

                if (! $hasEnrolledInReport) {
                    $hasEnrolledInReport = PeriodResult::where('enrollment_id', $enrollment->id)
                        ->whereIn('period_id', $relevantPeriodIds)
                        ->whereIn('course_subject_id', $groupCourseSubjectIds)
                        ->exists();
                }

                if (! $hasEnrolledInReport) {
                    continue;
                }
            }

            // 1. Agrupar nombres ordenados por rotation_order ASC y separados por comas
            $names = $groupSubjects->map(fn ($rgs) => $rgs->courseSubject?->subject?->name)->filter()->values();
            $subjectName = $names->isNotEmpty() ? $names->implode(', ') : $rg->name;

            // 2 & 3. Calificaciones por período según la materia efectivamente cursada
            $scores = [];
            foreach ($reportPeriods as $p) {
                $enrolledSubject = EnrollmentSubject::where('enrollment_id', $enrollment->id)
                    ->where('period_id', $p->id)
                    ->where('type', 'ROTATION')
                    ->where('status', 'ENROLLED')
                    ->where('is_active', true)
                    ->whereIn('course_subject_id', $groupCourseSubjectIds)
                    ->first();

                $csId = $enrolledSubject?->course_subject_id;
                if (! $csId) {
                    // Fallback para entornos donde el PeriodResult se creó directamente
                    $fallbackPr = $allPeriodResults->flatten()->first(function ($pr) use ($p, $groupCourseSubjectIds) {
                        return $pr->period_id === $p->id && $groupCourseSubjectIds->contains($pr->course_subject_id);
                    });
                    if ($fallbackPr) {
                        $csId = $fallbackPr->course_subject_id;
                    }
                }

                if ($csId) {
                    $pr = $allPeriodResults->get($csId, collect())->firstWhere('period_id', $p->id);
                    if ($pr !== null && $pr->subject_average !== null) {
                        $scores[$p->id] = (float) $pr->subject_average;
                    }
                }
            }

            // 10. Definitiva de rotación renormalizada sobre los períodos con nota válida
            $finalScore = null;
            if ($type->isFinal()) {
                $sumWeighted = 0.0;
                $sumWeights = 0.0;
                foreach ($reportPeriods as $p) {
                    if (isset($scores[$p->id])) {
                        $weight = (float) ($p->percentage > 0 ? $p->percentage : 1.0);
                        $sumWeighted += $scores[$p->id] * $weight;
                        $sumWeights += $weight;
                    }
                }
                if ($sumWeights > 0) {
                    $decimals = (int) ($gradingSystem?->decimal_places ?? 2);
                    $finalScore = round($sumWeighted / $sumWeights, $decimals);
                }
            }

            // Nivel de desempeño
            $performanceLevel = null;
            if ($gradingSystem && $gradingSystem->gradingScales->isNotEmpty()) {
                $scoreForScale = null;
                if ($type->isFinal() && $finalScore !== null) {
                    $scoreForScale = $finalScore;
                } elseif ($type->isPeriod() && $period && isset($scores[$period->id])) {
                    $scoreForScale = $scores[$period->id];
                }

                if ($scoreForScale !== null) {
                    $scale = $gradingSystem->gradingScales->first(function ($s) use ($scoreForScale) {
                        return (float) $s->min_score <= $scoreForScale && (float) $s->max_score >= $scoreForScale;
                    });
                    $performanceLevel = $scale?->name;
                }
            }

            // Docente, inasistencias y observaciones contextuales
            $groupAssignments = $groupCourseSubjectIds->map(function ($csId) use ($sectionAssignments, $rg) {
                $asgs = $sectionAssignments->get($csId, collect());

                return $asgs->firstWhere('rotation_group_id', $rg->id) ?? $asgs->first();
            })->filter();

            if ($type->isPeriod() && $period) {
                // H-BOL-ROT-06: En boletín de período, mostrar únicamente el docente de la materia rotativa cursada en este período
                $enrolledSubject = EnrollmentSubject::where('enrollment_id', $enrollment->id)
                    ->where('period_id', $period->id)
                    ->where('type', 'ROTATION')
                    ->where('status', 'ENROLLED')
                    ->where('is_active', true)
                    ->whereIn('course_subject_id', $groupCourseSubjectIds)
                    ->first();

                $csIdPeriod = $enrolledSubject?->course_subject_id;
                if (! $csIdPeriod) {
                    $fallbackPr = $allPeriodResults->flatten()->first(function ($pr) use ($period, $groupCourseSubjectIds) {
                        return $pr->period_id === $period->id && $groupCourseSubjectIds->contains($pr->course_subject_id);
                    });
                    if ($fallbackPr) {
                        $csIdPeriod = $fallbackPr->course_subject_id;
                    }
                }

                if ($csIdPeriod) {
                    $asgs = $sectionAssignments->get($csIdPeriod, collect());
                    $asg = $asgs->firstWhere('rotation_group_id', $rg->id) ?? $asgs->first();
                    $teacherName = $asg?->teacher?->user?->full_name ?? 'N/A';
                } else {
                    $teacherName = 'N/A';
                }
            } else {
                // En boletín final, mostrar los docentes únicos de las materias de la rotación
                $teacherNames = $groupAssignments->map(fn ($a) => $a?->teacher?->user?->full_name)->filter()->unique()->values();
                $teacherName = $teacherNames->isNotEmpty() ? $teacherNames->implode(', ') : 'N/A';
            }

            $absences = 0;
            foreach ($groupAssignments as $asg) {
                if ($asg && isset($attendances[$asg->id])) {
                    $absences += $attendances[$asg->id]->count();
                }
            }

            $obsList = $groupCourseSubjectIds->map(function ($csId) use ($observations) {
                return $observations[$csId]->observation ?? '';
            })->filter(fn ($o) => trim($o) !== '')->values();
            $observation = $obsList->implode(' / ');

            $subjectId = $groupSubjects->first()?->courseSubject?->subject_id ?? $rg->id;

            $rotationRows->push(new SubjectReportRow(
                subjectId: $subjectId,
                subjectName: $subjectName,
                teacherName: $teacherName,
                scores: $scores,
                finalScore: $finalScore,
                absences: $absences,
                observation: $observation,
                performanceLevel: $performanceLevel
            ));
        }

        return $regularRows->concat($rotationRows)->values();
    }

    protected function getGeneralObservation(Enrollment $enrollment, ReportType $type, ?Period $period, array $preloadedData): string
    {
        $obs = ReportObservation::where('enrollment_id', $enrollment->id)
            ->whereNull('course_subject_id')
            ->when($type->isPeriod(), fn ($q) => $q->where('period_id', $period->id))
            ->when($type->isFinal(), fn ($q) => $q->orderBy('period_id', 'desc'))
            ->first();

        return $obs?->observation ?? '';
    }

    protected function buildDisciplineRow(
        Enrollment $enrollment,
        ReportType $type,
        ?Period $period,
        Collection $reportPeriods
    ): ?object {
        $directorName = $enrollment->section?->directorTeacher?->user?->full_name ?? 'N/A';
        $finalCalc = $this->disciplineService->calculateFinalDiscipline($enrollment);

        $scores = [];
        foreach ($reportPeriods as $p) {
            $scores[$p->id] = $finalCalc->scores[$p->id] ?? null;
        }

        $finalScore = null;
        $performanceLevel = null;

        if ($type->isFinal()) {
            if ($finalCalc->is_complete) {
                $finalScore = $finalCalc->final_score;
                $performanceLevel = $finalCalc->scale_name;
            } else {
                $performanceLevel = 'Pendiente';
            }
        } elseif ($type->isPeriod() && $period) {
            $periodScore = $scores[$period->id] ?? null;
            if ($periodScore !== null) {
                $academicYear = $enrollment->academicYear;
                $gradingSystem = $academicYear?->gradingSystem ?? $enrollment->institution?->gradingSystem;
                $scale = $gradingSystem?->gradingScales?->first(function ($s) use ($periodScore) {
                    return $periodScore >= (float) $s->min_score && $periodScore <= (float) $s->max_score;
                });
                $performanceLevel = $scale?->name;
            }
        }

        return (object) [
            'name'             => 'COMPORTAMIENTO Y DISCIPLINA',
            'teacherName'      => $directorName,
            'scores'           => $scores,
            'finalScore'       => $finalScore,
            'performanceLevel' => $performanceLevel,
            'observation'      => $performanceLevel ?? '',
            'is_complete'      => $finalCalc->is_complete,
        ];
    }
}
