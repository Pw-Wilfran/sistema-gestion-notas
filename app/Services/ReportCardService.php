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
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ReportCardService
{
    protected StudentSummaryService $summaryService;

    public function __construct(
        protected PdfGenerator $pdfGenerator,
        protected ReportDataBuilder $dataBuilder,
        protected ReportCardRepository $repository,
        ?StudentSummaryService $summaryService = null
    ) {
        $this->summaryService = $summaryService ?? app(StudentSummaryService::class);
    }

    /**
     * Genera o previsualiza el boletín de un estudiante.
     * Valida que los resultados académicos existan antes de intentar generar.
     */
    public function generateForStudent(
        Enrollment|int $enrollment,
        ?int $periodId = null,
        ReportType $type = ReportType::PERIOD,
        bool $preview = false,
        ?User $generatedBy = null,
        array $preloadedData = []
    ): ReportCard|string {
        $enrollmentInstance = ($enrollment instanceof Enrollment)
            ? $enrollment
            : Enrollment::with([
                'student.user',
                'section.course',
                'section.directorTeacher.user',
                'academicYear.gradingSystem.gradingScales',
                'institution'
            ])->findOrFail($enrollment);

        $enrollmentId = $enrollmentInstance->id;
        $period = $preloadedData['period'] ?? ($periodId ? (($preloadedData['periods'] ?? null)?->firstWhere('id', $periodId) ?? Period::findOrFail($periodId)) : null);
        
        // B-002: Determinar usuario responsable de forma determinista sin fallbacks inseguros
        $responsibleUser = $generatedBy ?? Auth::user();
        if (!$responsibleUser) {
            throw new \InvalidArgumentException('Debe especificarse el usuario responsable de la generación del boletín.');
        }

        if ($responsibleUser->institution_id !== null && $responsibleUser->institution_id !== $enrollmentInstance->institution_id) {
            throw new \InvalidArgumentException('El usuario responsable no pertenece a la institución de la matrícula.');
        }

        // B-007: Validar prerrequisitos y coherencia académica antes de generar
        $this->validatePrerequisites($enrollmentInstance, $period, $type);

        $data = $this->dataBuilder->buildReportData($enrollmentInstance, $period, $type, $preloadedData);

        if ($preview) {
            return $this->pdfGenerator->render($data);
        }

        // B-001: Particionamiento físico por institution_id y enrollment_id
        $path = $this->getStoragePath($enrollmentInstance, $period, $type);
        $startTime = microtime(true);
        
        $this->pdfGenerator->generateAndStore($data, $path);
        
        $duration = microtime(true) - $startTime;
        // Leer métricas del disco 'local' (privado, mismo donde guarda PdfGenerator)
        $fullPath = \Illuminate\Support\Facades\Storage::disk('local')->path($path);
        $fileSize = file_exists($fullPath) ? filesize($fullPath) : null;
        $checksum = file_exists($fullPath) ? md5_file($fullPath) : null;

        // B-002: Persistir explícitamente institution_id y generated_by verificado
        return $this->repository->updateOrCreate(
            [
                'institution_id' => $enrollmentInstance->institution_id,
                'enrollment_id' => $enrollmentId,
                'period_id' => $periodId,
                'report_type' => $type->value,
            ],
            [
                'generated_by' => $responsibleUser->id,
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
        $section = Section::with([
            'academicYear.gradingSystem.gradingScales',
            'course',
            'directorTeacher.user'
        ])->findOrFail($sectionId);

        // B-007: Validación de coherencia año-sección-periodo
        $period = null;
        if ($periodId) {
            $period = Period::findOrFail($periodId);
            if ($period->academic_year_id !== $section->academic_year_id) {
                throw ValidationException::withMessages([
                    'period_id' => 'El período no pertenece al año académico de la sección.',
                ]);
            }
        }

        // B-009: Pre-carga de relaciones para optimizar la generación masiva
        $enrollments = Enrollment::where('section_id', $sectionId)
            ->where('academic_year_id', $section->academic_year_id)
            ->where('status', 'ACTIVE')
            ->with([
                'student.user',
                'section.course',
                'section.directorTeacher.user',
                'academicYear.gradingSystem.gradingScales',
                'institution'
            ])
            ->get();

        // 1. Precargar periodos de la sección
        $allPeriods = Period::where('academic_year_id', $section->academic_year_id)
            ->orderBy('number')
            ->get();

        // 2. Precargar asignaciones con docentes de la sección
        $sectionAssignments = \App\Models\AcademicAssignment::where('academic_year_id', $section->academic_year_id)
            ->where('section_id', $sectionId)
            ->where('is_active', true)
            ->with(['teacher.user', 'courseSubject.subject'])
            ->get()
            ->groupBy('course_subject_id');

        // 3. Precalcular contexto para StudentSummary
        $summaryContext = [];
        $totalStudents = $enrollments->count();

        if ($type->isPeriod() && $period) {
            $groupAverage = PeriodResult::where('period_id', $period->id)
                ->whereHas('enrollment', fn($q) => $q
                    ->where('section_id', $sectionId)
                    ->where('academic_year_id', $section->academic_year_id)
                    ->where('status', 'ACTIVE')
                )
                ->avg('subject_average') ?? 0;

            $groupScale = \App\Models\GradingScale::where('grading_system_id', $section->academicYear->grading_system_id)
                ->where('min_score', '<=', $groupAverage)
                ->where('max_score', '>=', $groupAverage)
                ->first();

            $periodRankings = $this->summaryService->calculateSectionPeriodRankings($sectionId, $period->id, [
                'enrollments' => $enrollments,
                'section_assignments' => $sectionAssignments,
            ]);

            $rankingTotal = count(array_filter($periodRankings, fn($pos) => !is_null($pos)));

            $summaryContext = [
                'group_average' => round($groupAverage, 2),
                'group_performance' => $groupScale?->name ?? 'N/A',
                'total_students' => $totalStudents,
                'period_rankings' => $periodRankings,
                'ranking_total' => $rankingTotal,
            ];
        } elseif ($type->isFinal()) {
            $groupAverage = FinalResult::whereHas('enrollment', fn($q) => $q
                ->where('section_id', $sectionId)
                ->where('academic_year_id', $section->academic_year_id)
                ->where('status', 'ACTIVE')
            )->avg('final_average') ?? 0;

            $groupScale = \App\Models\GradingScale::where('grading_system_id', $section->academicYear->grading_system_id)
                ->where('min_score', '<=', $groupAverage)
                ->where('max_score', '>=', $groupAverage)
                ->first();

            $currentLevel = $section->course->level;
            $nextGradeName = 'No aplica';
            if (is_numeric($currentLevel)) {
                $nextCourse = \App\Models\Course::where('institution_id', $section->course->institution_id ?? $section->academicYear->institution_id)
                    ->where('level', $currentLevel + 1)
                    ->first();
                $nextGradeName = $nextCourse ? strtoupper($nextCourse->name) : 'EGRESADO / GRADUADO';
            } else {
                $nextGradeName = 'PROMOVIDO AL SIGUIENTE GRADO';
            }

            $summaryContext = [
                'group_average' => round($groupAverage, 2),
                'group_performance' => $groupScale?->name ?? 'N/A',
                'total_students' => $totalStudents,
                'next_grade_name' => $nextGradeName,
            ];
        }

        $preloadedData = [
            'periods' => $allPeriods,
            'period' => $period,
            'section_assignments' => $sectionAssignments,
            'summary_context' => $summaryContext,
        ];

        $results = [];
        foreach ($enrollments as $enrollment) {
            $results[] = $this->generateForStudent(
                $enrollment,
                $periodId,
                $type,
                false,
                $generatedBy,
                $preloadedData
            );
        }

        return $results;
    }

    /**
     * B-001: Ruta de almacenamiento físicamente particionada por institución.
     */
    protected function getStoragePath(Enrollment $enrollment, ?Period $period, ReportType $type): string
    {
        $institutionId = $enrollment->institution_id;
        $yearId = $enrollment->academic_year_id;
        $folder = $type->isPeriod() ? $period->id : 'final';
        $fileName = sprintf(
            'boletin-%s-%s-%s.pdf',
            $enrollment->id,
            strtolower($type->value),
            $folder
        );

        return "report-cards/{$institutionId}/{$yearId}/{$folder}/{$fileName}";
    }

    /**
     * Valida que existan los resultados académicos necesarios antes de generar el boletín.
     * Evita generar un PDF vacío sin dar error claro al usuario.
     */
    protected function validatePrerequisites(Enrollment $enrollment, ?Period $period, ReportType $type): void
    {
        if ($type->isPeriod()) {
            // B-007: Coherencia de período con el año de la matrícula
            if ($period && $period->academic_year_id !== $enrollment->academic_year_id) {
                throw ValidationException::withMessages([
                    'period_id' => 'El período no pertenece al año académico de la matrícula.',
                ]);
            }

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
