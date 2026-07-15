<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Period;
use App\Models\Section;
use App\Models\ReportCard;
use App\Models\User;
use App\Enums\ReportType;
use App\Services\Generators\PdfGenerator;
use App\Repositories\ReportCardRepository;
use Illuminate\Support\Facades\DB;

class ReportCardService
{
    public function __construct(
        protected PdfGenerator $pdfGenerator,
        protected ReportDataBuilder $dataBuilder,
        protected ReportCardRepository $repository
    ) {}

    /**
     * Genera o previsualiza el boletín de un estudiante.
     */
    public function generateForStudent(
        int $enrollmentId,
        ?int $periodId = null,
        ReportType $type = ReportType::PERIOD,
        bool $preview = false,
        ?User $generatedBy = null
    ): ReportCard|string {
        $enrollment = Enrollment::with(['student.user', 'section.course', 'academicYear.gradingSystem.gradingScales'])->findOrFail($enrollmentId);
        $period = $periodId ? Period::findOrFail($periodId) : null;
        
        $data = $this->dataBuilder->buildReportData($enrollment, $period, $type);

        if ($preview) {
            return $this->pdfGenerator->render($data);
        }

        $path = $this->getStoragePath($enrollment, $period, $type);
        $startTime = microtime(true);
        
        $this->pdfGenerator->generateAndStore($data, $path);
        
        $duration = microtime(true) - $startTime;
        $fullPath = storage_path("app/public/{$path}");
        $fileSize = file_exists($fullPath) ? filesize($fullPath) : null;
        $checksum = file_exists($fullPath) ? md5_file($fullPath) : null;

        return $this->repository->updateOrCreate(
            [
                'enrollment_id' => $enrollmentId,
                'period_id' => $periodId,
                'report_type' => $type->value,
            ],
            [
                'generated_by' => $generatedBy?->id ?? User::first()?->id,
                'generated_at' => now(),
                'report_path' => $path,
                'status' => 'GENERATED',
                'generated_seconds' => round($duration, 4),
                'file_size' => $fileSize,
                'checksum' => $checksum,
            ]
        );
    }

    /**
     * Genera los boletines de todos los estudiantes de una sección.
     */
    public function generateForSection(
        int $sectionId,
        ?int $periodId = null,
        ReportType $type = ReportType::PERIOD,
        ?User $generatedBy = null
    ): array {
        $section = Section::findOrFail($sectionId);
        $enrollments = Enrollment::where('section_id', $sectionId)
            ->where('status', 'ACTIVE')
            ->get();

        $results = [];
        foreach ($enrollments as $enrollment) {
            $results[] = $this->generateForStudent($enrollment->id, $periodId, $type, false, $generatedBy);
        }

        return $results;
    }

    protected function getStoragePath(Enrollment $enrollment, ?Period $period, ReportType $type): string
    {
        $yearId = $enrollment->academic_year_id;
        $folder = $type->isPeriod() ? $period->id : 'final';
        $fileName = sprintf(
            'boletin-%s-%s-%s.pdf',
            $enrollment->student->user->username,
            strtolower($type->value),
            $folder
        );

        return "report-cards/{$yearId}/{$folder}/{$fileName}";
    }
}
