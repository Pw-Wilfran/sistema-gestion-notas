<?php

namespace App\Services;

use App\DTOs\ReportCardData;
use App\DTOs\SubjectReportRow;
use App\Enums\ReportType;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\FinalSubjectResult;
use App\Models\ReportObservation;
use App\Models\Attendance;
use App\Enums\AttendanceStatus;
use App\Enums\SectionShift;
use App\Enums\AcademicStage;
use Illuminate\Support\Collection;

class ReportDataBuilder
{
    public function __construct(
        protected StudentSummaryService $summaryService
    ) {}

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

        if (!$institution) {
            throw new \DomainException("No se pudo determinar la institución para la matrícula ID: {$enrollment->id}.");
        }
        $academicYear = $enrollment->academicYear;
        $gradingSystem = $academicYear->gradingSystem;

        // 1. Determinar periodos a mostrar
        $periods = $this->getPeriodsForReport($academicYear, $type, $period, $preloadedData);

        // 2. Obtener resultados y estructurar filas
        $subjects = $this->buildSubjectRows($enrollment, $type, $period, $preloadedData);

        // 3. Obtener resumen (usando el nuevo servicio)
        $summary = $this->summaryService->make($enrollment, $type->isPeriod() ? $period : null, $preloadedData['summary_context'] ?? []);

        // H-BOL-05: Sincronizar el conteo de asignaturas con las materias estructuradas para el reporte de período
        if ($type->isPeriod()) {
            $summary->total_subjects = $subjects->count();
        }

        // 4. Observación general
        $generalObservation = $this->getGeneralObservation($enrollment, $type, $period, $preloadedData);

        // 5. Preparar Logo (Base64 recomendado para PDFs)
        $logoBase64 = $preloadedData['logo_url'] ?? null;
        if (!$logoBase64 && !empty($institution->logo_url)) {
            $cacheKey = 'institution_logo_base64_' . md5($institution->logo_url);

            $logoBase64 = \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addHours(24), function () use ($institution) {
                try {
                    $response = \Illuminate\Support\Facades\Http::timeout(5)->get($institution->logo_url);
                    if ($response->successful()) {
                        $mimeType = $response->header('Content-Type') ?? 'image/jpeg';
                        return 'data:' . $mimeType . ';base64,' . base64_encode($response->body());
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
            : (AcademicStage::tryFrom((string)$academicStage)?->label() ?? (is_string($academicStage) && trim($academicStage) !== '' ? $academicStage : null));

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
                    : (SectionShift::tryFrom((string)$enrollment->section->shift)?->label() ?? $enrollment->section->shift),
                'director_name' => $enrollment->section->directorTeacher?->user?->full_name ?? 'N/A',
                'academic_program' => $academicProgram,
            ],
            academicYear: (object) [
                'year' => $academicYear->year,
            ],
            periods: $periods->map(fn($p) => (object)['id' => $p->id, 'name' => $p->name]),
            subjects: $subjects,
            summary: $summary,
            gradingScales: $gradingSystem->gradingScales
                ->sortByDesc(fn($s) => (float)$s->min_score)
                ->values()
                ->map(fn($s) => (object)[
                    'name' => $s->name,
                    'min_score' => $s->min_score,
                    'max_score' => $s->max_score,
                ]),
            generalObservation: $generalObservation,
            logoBase64: $logoBase64,
            signatures: [] // Implementar según necesidad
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

    protected function buildSubjectRows(Enrollment $enrollment, ReportType $type, ?Period $period, array $preloadedData): Collection
    {
        if (isset($preloadedData['periods']) && $preloadedData['periods'] instanceof Collection) {
            $periods = $preloadedData['periods'];
            if ($type->isPeriod() && $period) {
                $relevantPeriodIds = $periods->where('number', '<=', $period->number)->pluck('id');
            } else {
                $relevantPeriodIds = $periods->pluck('id');
            }
        } else {
            $periodsQuery = Period::where('academic_year_id', $enrollment->academic_year_id);
            if ($type->isPeriod() && $period) {
                $periodsQuery->where('number', '<=', $period->number);
            }
            $relevantPeriodIds = $periodsQuery->pluck('id');
        }

        // F-007: Cargar asignaciones de la sección del estudiante para resolver docente y asistencias contextuales
        $studentRotationGroupIds = \App\Models\EnrollmentRotationGroup::where('enrollment_id', $enrollment->id)
            ->where('is_active', true)
            ->pluck('rotation_group_id');

        $sectionAssignments = $preloadedData['section_assignments'] ?? \App\Models\AcademicAssignment::where('academic_year_id', $enrollment->academic_year_id)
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

            if (!$period || $enrollment->wasEnrolledInPeriod($period)) {
                $allAssignments = ($sectionAssignments instanceof Collection)
                    ? $sectionAssignments->flatten()
                    : collect($sectionAssignments)->flatten();

                foreach ($allAssignments as $assignment) {
                    if (!$assignment->is_active) {
                        continue;
                    }

                    $assignment->loadMissing(['courseSubject.subject', 'teacher.user']);
                    $cs = $assignment->courseSubject;
                    if (!$cs || !$cs->is_active) {
                        continue;
                    }

                    // Aislamiento: asegurar que la materia pertenece al curso de la sección del estudiante
                    if ($enrollment->section?->course_id && $cs->course_id !== $enrollment->section->course_id) {
                        continue;
                    }

                    $applies = false;
                    if (!$assignment->isRotationSubject() && !$assignment->rotation_group_id) {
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

                    if ($applies && !$expectedSubjectsMap->has($cs->id)) {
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
            ->when($type->isPeriod(), fn($q) => $q->where('period_id', $period->id))
            ->whereNotNull('course_subject_id')
            ->get()
            ->keyBy('course_subject_id');

        // Necesitamos los PeriodResult de los periodos relevantes para llenar las columnas
        $allPeriodResults = PeriodResult::where('enrollment_id', $enrollment->id)
            ->whereIn('period_id', $relevantPeriodIds)
            ->get()
            ->groupBy('course_subject_id');

        return $baseResults->map(function ($result) use ($type, $period, $attendances, $observations, $allPeriodResults, $sectionAssignments, $studentRotationGroupIds) {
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
    }

    protected function getGeneralObservation(Enrollment $enrollment, ReportType $type, ?Period $period, array $preloadedData): string
    {
        $obs = ReportObservation::where('enrollment_id', $enrollment->id)
            ->whereNull('course_subject_id')
            ->when($type->isPeriod(), fn($q) => $q->where('period_id', $period->id))
            ->when($type->isFinal(), fn($q) => $q->orderBy('period_id', 'desc'))
            ->first();

        return $obs?->observation ?? '';
    }
}
