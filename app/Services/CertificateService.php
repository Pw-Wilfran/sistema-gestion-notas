<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
use App\Models\PeriodResult;
use App\Models\RotationGroup;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Validation\ValidationException;

class CertificateService
{
    /**
     * Genera el certificado de matrícula para un estudiante.
     *
     * @param Enrollment $enrollment
     * @return \Barryvdh\DomPDF\PDF
     */
    public function generateEnrollmentCertificate(Enrollment $enrollment)
    {
        // Cargamos todas las relaciones necesarias para el certificado
        $enrollment->load([
            'student.user',
            'section.course',
            'academicYear.institution',
        ]);

        $institution = $enrollment->academicYear->institution;
        $logoBase64 = $this->getLogoBase64($institution);

        $data = [
            'enrollment'  => $enrollment,
            'student'     => $enrollment->student,
            'course'      => $enrollment->section->course,
            'section'     => $enrollment->section,
            'year'        => $enrollment->academicYear,
            'institution' => $institution,
            'logoBase64'  => $logoBase64,
            'date'        => now(),
        ];

        return Pdf::loadView('certificates.student-enrollment', $data)
            ->setPaper('letter', 'portrait');
    }

    /**
     * Genera el certificado de notas (calificaciones finales) para un estudiante.
     *
     * @param Enrollment $enrollment
     * @return \Barryvdh\DomPDF\PDF
     */
    public function generateGradesCertificate(Enrollment $enrollment)
    {
        // Cargamos todas las relaciones necesarias para el certificado de notas
        $enrollment->load([
            'student.user',
            'section.course',
            'academicYear.institution',
            'academicYear.periods',
            'academicYear.gradingSystem.gradingScales',
            'finalSubjectResults.courseSubject.subject.area',
            'finalSubjectResults.gradingScale',
            'finalResult.gradingScale',
            'disciplineResult',
        ]);

        $institution = $enrollment->academicYear->institution;
        $logoBase64 = $this->getLogoBase64($institution);

        if (!$enrollment->finalResult) {
            throw ValidationException::withMessages([
                'enrollment_id' => 'No se puede emitir el certificado de calificaciones finales porque el estudiante aún no cuenta con un resultado final consolidado.',
            ]);
        }

        $gradingScales = $enrollment->academicYear->gradingSystem ? $enrollment->academicYear->gradingSystem->gradingScales : collect();
        $decimalPlaces = (int) ($enrollment->academicYear->gradingSystem?->decimal_places ?? 1);

        // Helper para resolver escala institucional por puntaje
        $resolveScale = function ($score) use ($gradingScales) {
            if ($score === null || $gradingScales->isEmpty()) {
                return null;
            }
            $numScore = (float) $score;
            $scale = $gradingScales->first(function ($s) use ($numScore) {
                return $numScore >= (float) $s->min_score && $numScore <= (float) $s->max_score;
            });
            if (!$scale) {
                $rounded = round($numScore, 1);
                $scale = $gradingScales->first(function ($s) use ($rounded) {
                    return $rounded >= (float) $s->min_score && $rounded <= (float) $s->max_score;
                });
            }
            return $scale;
        };

        // Asignar escala dinámicamente si falta en finalResult
        if ($enrollment->finalResult && !$enrollment->finalResult->gradingScale && $enrollment->finalResult->final_average !== null) {
            $enrollment->finalResult->gradingScale = $resolveScale($enrollment->finalResult->final_average);
        }

        // C-DISC: Obtener y resolver calificación de disciplina (fuente primaria: períodos)
        $disciplineData = null;
        $disciplineResult = null;

        $hasPeriodResults = \App\Models\DisciplinePeriodResult::where('enrollment_id', $enrollment->id)->exists();
        if ($hasPeriodResults) {
            $finalDiscipline = app(DisciplineService::class)->calculateFinalDiscipline($enrollment);
            if ($finalDiscipline && $finalDiscipline->is_complete && $finalDiscipline->final_score !== null) {
                $disciplineData = [
                    'score'      => $finalDiscipline->final_score,
                    'scale_name' => $finalDiscipline->scale_name,
                    'scale'      => $finalDiscipline->scale,
                    'formatted'  => $finalDiscipline->formatted,
                ];
            } else {
                $disciplineData = [
                    'score'      => null,
                    'scale_name' => 'Pendiente',
                    'scale'      => null,
                    'formatted'  => 'Pendiente',
                ];
            }
        } else {
            // Compatibilidad histórica: si no existen registros por período, consultar registro anual preexistente
            $disciplineResult = $enrollment->disciplineResult;
            if ($disciplineResult && $disciplineResult->score !== null) {
                $numDisciplineScore = (float) $disciplineResult->score;
                $disciplineScale = $disciplineResult->resolveGradingScale() ?? $resolveScale($numDisciplineScore);
                $disciplineData = [
                    'score'      => $numDisciplineScore,
                    'scale_name' => $disciplineScale?->name,
                    'scale'      => $disciplineScale,
                    'formatted'  => number_format($numDisciplineScore, $decimalPlaces),
                ];
            }
        }

        // F-ROT: Identificar grupos de rotación activos del estudiante
        $studentRotationGroupIds = EnrollmentRotationGroup::where('enrollment_id', $enrollment->id)
            ->where('is_active', true)
            ->pluck('rotation_group_id');

        $rotationGroups = $studentRotationGroupIds->isNotEmpty()
            ? RotationGroup::whereIn('id', $studentRotationGroupIds)
            ->where('is_active', true)
            ->with([
                'rotationGroupSubjects' => function ($q) {
                    $q->where('is_active', true)
                        ->with('courseSubject.subject.area')
                        ->orderBy('rotation_order', 'asc');
                },
            ])
            ->get()
            : collect();

        $allRotationCourseSubjectIds = $rotationGroups->flatMap(function ($rg) {
            return $rg->rotationGroupSubjects->pluck('course_subject_id');
        })->unique()->values();

        $results = $enrollment->finalSubjectResults;
        $areas = [];

        // 1. Procesar asignaturas regulares (excluyendo asignaturas de rotación asignadas)
        $regularResults = $results->reject(function ($result) use ($allRotationCourseSubjectIds) {
            return $allRotationCourseSubjectIds->contains($result->course_subject_id);
        });

        foreach ($regularResults as $result) {
            $courseSubject = $result->courseSubject;
            if (!$courseSubject || !$courseSubject->subject) {
                continue;
            }

            // Asignar escala institucional dinámicamente si falta
            if (!$result->gradingScale && $result->final_average !== null) {
                $result->gradingScale = $resolveScale($result->final_average);
            }

            $subject = $courseSubject->subject;
            $area = $subject->area;
            $areaId = $area ? $area->id : 0;

            if (!isset($areas[$areaId])) {
                $areas[$areaId] = [
                    'area' => $area,
                    'subjects' => []
                ];
            }

            $areas[$areaId]['subjects'][] = [
                'name' => $subject->name,
                'weekly_hours' => $courseSubject->weekly_hours,
                'final_average' => $result->final_average,
                'scale_name' => $result->gradingScale?->name,
                'subject' => $subject,
                'courseSubject' => $courseSubject,
                'result' => $result,
                'is_rotation' => false,
            ];
        }

        // 2. Procesar grupos de rotación (agrupación visual como en boletines de fin de año)
        if ($rotationGroups->isNotEmpty()) {
            $reportPeriods = $enrollment->academicYear->periods ? $enrollment->academicYear->periods->sortBy('number') : collect();

            // Cargar PeriodResults del estudiante para calcular notas de rotación
            $allPeriodResults = PeriodResult::where('enrollment_id', $enrollment->id)
                ->whereIn('course_subject_id', $allRotationCourseSubjectIds)
                ->get()
                ->groupBy('course_subject_id');

            // Cargar EnrollmentSubject de rotación del estudiante
            $rotationEnrollments = EnrollmentSubject::where('enrollment_id', $enrollment->id)
                ->where('type', 'ROTATION')
                ->where('status', 'ENROLLED')
                ->where('is_active', true)
                ->whereIn('course_subject_id', $allRotationCourseSubjectIds)
                ->get();

            foreach ($rotationGroups as $rg) {
                $groupSubjects = $rg->rotationGroupSubjects;
                if ($groupSubjects->isEmpty()) {
                    continue;
                }

                $groupCourseSubjectIds = $groupSubjects->pluck('course_subject_id');

                // 1. Nombres de materias ordenados por rotation_order ASC y separados por coma
                $names = $groupSubjects->map(fn($rgs) => $rgs->courseSubject?->subject?->name)->filter()->values();
                $subjectName = $names->isNotEmpty() ? $names->implode(', ') : $rg->name;

                // 2. Área a la que pertenece el bloque de rotación (del primer elemento)
                $firstSubject = $groupSubjects->first()?->courseSubject?->subject;
                $area = $firstSubject?->area;
                $areaId = $area ? $area->id : 0;

                // 3. Intensidad horaria real del bloque (sin sumar ni multiplicar)
                $weeklyHours = $groupSubjects->first()?->courseSubject?->weekly_hours;

                // 4. Calificación oficial consolidada de la rotación (fórmula oficial de ReportDataBuilder / Final)
                $scores = [];
                foreach ($reportPeriods as $p) {
                    $enrolledSubject = $rotationEnrollments->first(function ($es) use ($p, $groupCourseSubjectIds) {
                        return $es->period_id === $p->id && $groupCourseSubjectIds->contains($es->course_subject_id);
                    });

                    $csId = $enrolledSubject?->course_subject_id;
                    if (!$csId) {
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

                $finalScore = null;
                if (!empty($scores) && $reportPeriods->isNotEmpty()) {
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
                        $finalScore = round($sumWeighted / $sumWeights, $decimalPlaces);
                    }
                }

                // Fallback para entornos/tests donde se definieron directamente FinalSubjectResults para la rotación
                if ($finalScore === null) {
                    $rotationFsr = $results->whereIn('course_subject_id', $groupCourseSubjectIds)->filter(fn($r) => $r->final_average !== null);
                    if ($rotationFsr->isNotEmpty()) {
                        $finalScore = round($rotationFsr->avg('final_average'), $decimalPlaces);
                    }
                }

                // 5. Nivel de desempeño institucional para la calificación de la rotación
                $scale = $resolveScale($finalScore);

                $mockResult = (object) [
                    'final_average' => $finalScore,
                    'gradingScale' => $scale,
                ];

                if (!isset($areas[$areaId])) {
                    $areas[$areaId] = [
                        'area' => $area,
                        'subjects' => []
                    ];
                }

                $areas[$areaId]['subjects'][] = [
                    'name' => $subjectName,
                    'weekly_hours' => $weeklyHours,
                    'final_average' => $finalScore,
                    'scale_name' => $scale?->name,
                    'subject' => (object) ['name' => $subjectName],
                    'courseSubject' => (object) ['weekly_hours' => $weeklyHours],
                    'result' => $mockResult,
                    'is_rotation' => true,
                ];
            }
        }

        $data = [
            'enrollment'        => $enrollment,
            'student'           => $enrollment->student,
            'course'            => $enrollment->section->course,
            'section'           => $enrollment->section,
            'year'              => $enrollment->academicYear,
            'institution'       => $institution,
            'logoBase64'        => $logoBase64,
            'areas'             => $areas,
            'finalResult'       => $enrollment->finalResult,
            'disciplineResult'  => $disciplineResult,
            'disciplineData'    => $disciplineData,
            'date'              => now()->locale('es'),
        ];

        return Pdf::loadView('certificates.student-grades', $data)
            ->setPaper('letter', 'portrait');
    }

    /**
     * Obtiene la imagen del logo en base64 para embeberla en el PDF.
     */
    private function getLogoBase64($institution)
    {
        if (empty($institution) || empty($institution->logo_url)) {
            return null;
        }

        $cacheKey = 'institution_logo_base64_' . md5($institution->logo_url);

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addHours(24), function () use ($institution) {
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
}
