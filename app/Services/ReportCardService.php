<?php

namespace App\Services;

use App\DTOs\ReportCardData;
use App\Exceptions\BusinessException;
use App\Models\Enrollment;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\ReportCard;
use App\Models\ReportObservation;
use App\Models\Signature;
use App\Models\User;
use App\Models\Recovery;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\GradingSystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Audit;

class ReportCardService
{
    public function __construct(
        protected PdfReportService $pdfReportService,
    ) {
    }

    public function generate(int $enrollmentId, ?int $periodId, string $reportType, ?User $generatedBy): ReportCard
    {
        return DB::transaction(function () use ($enrollmentId, $periodId, $reportType, $generatedBy) {
            // 1. Buscar matrícula con relaciones
            $enrollment = Enrollment::with([
                'student.user', 
                'section.course', 
                'section.directorTeacher.user',
                'academicYear'
            ])->findOrFail($enrollmentId);

            // 2. Validar matrícula activa
            if ($enrollment->status !== 'ACTIVE') {
                throw new BusinessException('The enrollment is not active.');
            }

            // 3. Validar período (si es reporte de período)
            $period = null;
            if ($reportType === 'PERIOD') {
                if (!$periodId) {
                    throw new BusinessException('Period ID is required for period report cards.');
                }

                $period = Period::findOrFail($periodId);

                if ($period->status !== 'CLOSED') {
                    throw new BusinessException('The period is not closed.');
                }

                // Validar que existan resultados de período
                $periodResultsExist = PeriodResult::where('enrollment_id', $enrollmentId)
                    ->where('period_id', $periodId)
                    ->exists();

                if (!$periodResultsExist) {
                    throw new BusinessException('No period results found for this student.');
                }
            } else {
                // Validar que existan resultados finales
                $finalResultExists = FinalResult::where('enrollment_id', $enrollmentId)->exists();
                if (!$finalResultExists) {
                    throw new BusinessException('No final results found for this student.');
                }
            }

            // 4. Buscar institución
            $institution = Institution::where('is_active', true)->firstOrFail();

            // 5. Buscar notas con relaciones completas
            $grades = $this->getGrades($enrollmentId, $periodId, $reportType);

            // 6. Buscar observaciones
            $observations = $this->getObservations($enrollmentId, $periodId, $reportType);

            // 7. Buscar firmas
            $signatures = Signature::with('user')->where('is_active', true)->get();

            // 8. Calcular promedio del grupo
            $groupAverage = $this->calculateGroupAverage($enrollment, $periodId, $reportType);
            
            // 9. Calcular asistencia general
            $attendance = $this->calculateAttendance($enrollmentId, $periodId, $reportType);

            // 10. Obtener datos adicionales
            $finalResult = $reportType === 'FINAL' ? FinalResult::with('gradingScale')->where('enrollment_id', $enrollmentId)->first() : null;
            $academicYear = $enrollment->academicYear;
            $recoveries = $this->getRecoveries($enrollmentId, $periodId, $reportType);
            $subjectAttendance = $this->calculateSubjectAttendance($enrollmentId, $periodId, $reportType);
            $gradingSystem = $academicYear?->gradingSystem;
            $academicAssignments = $this->getAcademicAssignments($enrollment);
            $totalStudentsInSection = Enrollment::where('section_id', $enrollment->section_id)
                ->where('academic_year_id', $enrollment->academic_year_id)
                ->where('status', 'ACTIVE')
                ->count();

            // 11. Construir DTO
            $reportCardData = new ReportCardData(
                institution: $institution,
                enrollment: $enrollment,
                period: $period,
                reportType: $reportType,
                grades: $grades,
                observations: $observations,
                signatures: $signatures,
                groupAverage: $groupAverage,
                attendance: $attendance,
                finalResult: $finalResult,
                academicYear: $academicYear,
                recoveries: $recoveries,
                subjectAttendance: $subjectAttendance,
                gradingSystem: $gradingSystem,
                academicAssignments: $academicAssignments,
                totalStudentsInSection: $totalStudentsInSection,
            );

            // 12. Generar PDF
            $pdfPath = $this->pdfReportService->generatePdf($reportCardData);

            // 13. Crear ReportCard
            $userId = $generatedBy ? $generatedBy->id : User::first()?->id;
            $reportCard = ReportCard::updateOrCreate(
                [
                    'enrollment_id' => $enrollmentId,
                    'period_id' => $periodId,
                    'report_type' => $reportType,
                ],
                [
                    'generated_by' => $userId,
                    'report_path' => $pdfPath,
                ]
            );

            // 14. Crear registro de auditoría
            Audit::create([
                'user_id' => $userId,
                'action' => 'GENERATE_REPORT_CARD',
                'affected_table' => 'report_cards',
                'affected_id' => $reportCard->id,
                'old_values' => null,
                'new_values' => $reportCard->toArray(),
                'description' => "Generated report card ({$reportType}) for enrollment {$enrollmentId}" . ($periodId ? " in period {$periodId}" : ""),
            ]);

            return $reportCard;
        });
    }

    protected function getGrades(int $enrollmentId, ?int $periodId, string $reportType): \Illuminate\Support\Collection
    {
        if ($reportType === 'PERIOD') {
            return PeriodResult::with([
                'courseSubject.subject.area',
                'gradingScale'
            ])
                ->where('enrollment_id', $enrollmentId)
                ->where('period_id', $periodId)
                ->get();
        }

        return FinalSubjectResult::with([
            'courseSubject.subject.area',
            'gradingScale'
        ])
            ->where('enrollment_id', $enrollmentId)
            ->get();
    }

    protected function getObservations(int $enrollmentId, ?int $periodId, string $reportType): \Illuminate\Support\Collection
    {
        $query = ReportObservation::with(['teacher.user', 'courseSubject.subject'])
            ->where('enrollment_id', $enrollmentId);

        if ($reportType === 'PERIOD') {
            $query->where('period_id', $periodId);
        }

        return $query->get();
    }

    protected function getRecoveries(int $enrollmentId, ?int $periodId, string $reportType): \Illuminate\Support\Collection
    {
        $query = Recovery::with(['courseSubject.subject', 'teacher.user'])
            ->where('enrollment_id', $enrollmentId);

        if ($reportType === 'PERIOD' && $periodId) {
            $query->where('period_id', $periodId);
        }

        return $query->get();
    }

    protected function getAcademicAssignments(Enrollment $enrollment): \Illuminate\Support\Collection
    {
        return AcademicAssignment::with([
            'teacher.user',
            'courseSubject.subject'
        ])
            ->where('section_id', $enrollment->section_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('is_active', true)
            ->get();
    }

    protected function calculateGroupAverage(Enrollment $enrollment, ?int $periodId, string $reportType): ?float
    {
        $sectionId = $enrollment->section_id;
        $academicYearId = $enrollment->academic_year_id;

        $enrollmentIds = Enrollment::where('section_id', $sectionId)
            ->where('academic_year_id', $academicYearId)
            ->where('status', 'ACTIVE')
            ->pluck('id');

        if ($reportType === 'PERIOD') {
            return PeriodResult::whereIn('enrollment_id', $enrollmentIds)
                ->where('period_id', $periodId)
                ->avg('subject_average');
        }

        return FinalResult::whereIn('enrollment_id', $enrollmentIds)->avg('final_average');
    }

    protected function calculateAttendance(int $enrollmentId, ?int $periodId, string $reportType): array
    {
        $query = \App\Models\Attendance::where('enrollment_id', $enrollmentId);

        if ($reportType === 'PERIOD' && $periodId) {
            $query->where('period_id', $periodId);
        } else {
            $academicYearId = Enrollment::findOrFail($enrollmentId)->academic_year_id;
            $periodIds = Period::where('academic_year_id', $academicYearId)->pluck('id');
            $query->whereIn('period_id', $periodIds);
        }

        return [
            'present' => $query->clone()->where('status', 'PRESENT')->count(),
            'absent' => $query->clone()->where('status', 'ABSENT')->count(),
            'late' => $query->clone()->where('status', 'LATE')->count(),
            'justified' => $query->clone()->where('status', 'JUSTIFIED')->count(),
        ];
    }

    protected function calculateSubjectAttendance(int $enrollmentId, ?int $periodId, string $reportType): array
    {
        $query = \App\Models\Attendance::with('assignment.courseSubject.subject')
            ->where('enrollment_id', $enrollmentId);

        if ($reportType === 'PERIOD' && $periodId) {
            $query->where('period_id', $periodId);
        } else {
            $academicYearId = Enrollment::findOrFail($enrollmentId)->academic_year_id;
            $periodIds = Period::where('academic_year_id', $academicYearId)->pluck('id');
            $query->whereIn('period_id', $periodIds);
        }

        $attendances = $query->get();
        $subjectAttendance = [];

        foreach ($attendances as $attendance) {
            if ($attendance->assignment && $attendance->assignment->courseSubject) {
                $subjectId = $attendance->assignment->courseSubject->subject_id;
                $subjectName = $attendance->assignment->courseSubject->subject->name;
                
                if (!isset($subjectAttendance[$subjectId])) {
                    $subjectAttendance[$subjectId] = [
                        'name' => $subjectName,
                        'absent' => 0,
                        'late' => 0,
                        'justified' => 0,
                    ];
                }

                if ($attendance->status === 'ABSENT') {
                    $subjectAttendance[$subjectId]['absent']++;
                } elseif ($attendance->status === 'LATE') {
                    $subjectAttendance[$subjectId]['late']++;
                } elseif ($attendance->status === 'JUSTIFIED') {
                    $subjectAttendance[$subjectId]['justified']++;
                }
            }
        }

        return $subjectAttendance;
    }

    public function regenerate(ReportCard $reportCard, ?User $generatedBy): ReportCard
    {
        $oldValues = $reportCard->toArray();
        if ($reportCard->report_path && Storage::exists($reportCard->report_path)) {
            Storage::delete($reportCard->report_path);
        }

        $newReportCard = $this->generate(
            $reportCard->enrollment_id,
            $reportCard->period_id,
            $reportCard->report_type,
            $generatedBy
        );

        $userId = $generatedBy ? $generatedBy->id : User::first()?->id;
        Audit::create([
            'user_id' => $userId,
            'action' => 'REGENERATE_REPORT_CARD',
            'affected_table' => 'report_cards',
            'affected_id' => $newReportCard->id,
            'old_values' => $oldValues,
            'new_values' => $newReportCard->toArray(),
            'description' => "Regenerated report card ({$newReportCard->report_type}) for enrollment {$newReportCard->enrollment_id}",
        ]);

        return $newReportCard;
    }

    public function generateForSection(int $sectionId, int $periodId, ?User $generatedBy): array
    {
        $enrollments = Enrollment::where('section_id', $sectionId)
            ->where('status', 'ACTIVE')
            ->get();

        $results = ['success' => [], 'failed' => []];

        foreach ($enrollments as $enrollment) {
            try {
                $reportCard = $this->generate(
                    $enrollment->id,
                    $periodId,
                    'PERIOD',
                    $generatedBy
                );
                $results['success'][] = $reportCard;
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'enrollment_id' => $enrollment->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    public function generateFinalForSection(int $sectionId, ?User $generatedBy): array
    {
        $enrollments = Enrollment::where('section_id', $sectionId)
            ->where('status', 'ACTIVE')
            ->get();

        $results = ['success' => [], 'failed' => []];

        foreach ($enrollments as $enrollment) {
            try {
                $reportCard = $this->generate(
                    $enrollment->id,
                    null,
                    'FINAL',
                    $generatedBy
                );
                $results['success'][] = $reportCard;
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'enrollment_id' => $enrollment->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }
}
