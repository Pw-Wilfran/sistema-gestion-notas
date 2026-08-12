<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Period;
use App\Models\Section;
use App\Models\ReportCard;
use App\Models\PeriodResult;
use App\Models\FinalSubjectResult;
use App\Models\FinalResult;
use App\Models\User;
use App\Enums\ReportType;
use App\Services\Generators\PdfGenerator;
use App\Repositories\ReportCardRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportCardService
{
    public function __construct(
        protected PdfGenerator $pdfGenerator,
        protected ReportDataBuilder $dataBuilder,
        protected ReportCardRepository $repository
    ) {}

    /**
     * Genera o previsualiza el boletín de un estudiante.
     * Valida que los resultados académicos existan antes de intentar generar.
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
        
        // Validar prerrequisitos antes de generar
        $this->validatePrerequisites($enrollment, $period, $type);

        $data = $this->dataBuilder->buildReportData($enrollment, $period, $type);

        if ($preview) {
            return $this->pdfGenerator->render($data);
        }

        $path = $this->getStoragePath($enrollment, $period, $type);
        $startTime = microtime(true);
        
        $this->pdfGenerator->generateAndStore($data, $path);
        
        $duration = microtime(true) - $startTime;
        // Leer métricas del disco 'local' (privado, mismo donde guarda PdfGenerator)
        $fullPath = \Illuminate\Support\Facades\Storage::disk('local')->path($path);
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

    /**
     * Valida que existan los resultados académicos necesarios antes de generar el boletín.
     * Evita generar un PDF vacío sin dar error claro al usuario.
     */
    protected function validatePrerequisites(Enrollment $enrollment, ?Period $period, ReportType $type): void
    {
        if ($type->isPeriod()) {
            // Para boletín de período: verificar que existan PeriodResult
            $hasPeriodResults = PeriodResult::where('enrollment_id', $enrollment->id)
                ->where('period_id', $period->id)
                ->exists();

            if (!$hasPeriodResults) {
                throw ValidationException::withMessages([
                    'period_id' => 'No existen resultados de período calculados para este estudiante. Calcule los resultados antes de generar el boletín.',
                ]);
            }
        } else {
            // Para boletín final: verificar que existan FinalSubjectResult y FinalResult
            $hasFinalSubjectResults = FinalSubjectResult::where('enrollment_id', $enrollment->id)->exists();

            if (!$hasFinalSubjectResults) {
                throw ValidationException::withMessages([
                    'enrollment_id' => 'No existen resultados finales por materia para este estudiante. Consolide los resultados finales antes de generar el boletín.',
                ]);
            }

            $hasFinalResult = FinalResult::where('enrollment_id', $enrollment->id)->exists();

            if (!$hasFinalResult) {
                throw ValidationException::withMessages([
                    'enrollment_id' => 'No existe el resultado final general para este estudiante. Calcule el resultado final antes de generar el boletín.',
                ]);
            }
        }
    }
}
