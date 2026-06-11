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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportCardService
{
    public function __construct(
        protected PdfReportService $pdfReportService,
    ) {
    }

    public function generate(int $enrollmentId, ?int $periodId, string $reportType, ?User $generatedBy): ReportCard
    {
        return DB::transaction(function () use ($enrollmentId, $periodId, $reportType, $generatedBy) {
            // 1. Buscar matrícula
            $enrollment = Enrollment::with(['student.user', 'section.course', 'section.directorTeacher.user'])->findOrFail($enrollmentId);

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

            // 5. Buscar notas
            $grades = $this->getGrades($enrollmentId, $periodId, $reportType);

            // 6. Buscar observaciones
            $observations = $this->getObservations($enrollmentId, $periodId, $reportType);

            // 7. Buscar firmas
            $signatures = Signature::with('user')->where('is_active', true)->get();

            // 8. Calcular promedio del grupo
            $groupAverage = $this->calculateGroupAverage($enrollment, $periodId, $reportType);

            // 9. Construir DTO
            $reportCardData = new ReportCardData(
                institution: $institution,
                enrollment: $enrollment,
                period: $period,
                reportType: $reportType,
                grades: $grades,
                observations: $observations,
                signatures: $signatures,
                groupAverage: $groupAverage,
            );

            // 10. Generar PDF
            $pdfPath = $this->pdfReportService->generatePdf($reportCardData);

            // 11. Crear ReportCard
            $userId = $generatedBy ? $generatedBy->id : User::first()?->id;
            return ReportCard::updateOrCreate(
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
        });
    }

    protected function getGrades(int $enrollmentId, ?int $periodId, string $reportType): \Illuminate\Support\Collection
    {
        if ($reportType === 'PERIOD') {
            return PeriodResult::with(['courseSubject.subject', 'performanceLevel'])
                ->where('enrollment_id', $enrollmentId)
                ->where('period_id', $periodId)
                ->get();
        }

        return FinalSubjectResult::with(['courseSubject.subject', 'performanceLevel'])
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

    public function regenerate(ReportCard $reportCard, ?User $generatedBy): ReportCard
    {
        // Eliminar archivo anterior si existe
        if ($reportCard->report_path && Storage::exists($reportCard->report_path)) {
            Storage::delete($reportCard->report_path);
        }

        return $this->generate(
            $reportCard->enrollment_id,
            $reportCard->period_id,
            $reportCard->report_type,
            $generatedBy
        );
    }
}
