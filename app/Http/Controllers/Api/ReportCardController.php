<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReportCardResource;
use App\Models\ReportCard;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Period;
use App\Services\ReportCardService;
use App\Enums\ReportType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class ReportCardController extends Controller
{
    public function __construct(
        protected ReportCardService $reportCardService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', ReportCard::class);
        $request->validate([
            'report_type' => 'required|in:PERIOD,FINAL',
            'period_id' => 'required_if:report_type,PERIOD',
        ]);

        $reportType = $request->report_type;
        $periodId = $request->period_id;

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // B-007: Validar que period_id y academic_year_id pertenezcan a la institución del usuario
        if ($periodId && $user->institution_id !== null) {
            $validPeriod = \App\Models\Period::where('id', $periodId)
                ->where('institution_id', $user->institution_id)
                ->exists();
            if (!$validPeriod) {
                return response()->json([
                    'message' => 'El período especificado no pertenece a su institución.',
                ], 404);
            }
        }

        if ($request->filled('academic_year_id') && $user->institution_id !== null) {
            $validYear = \App\Models\AcademicYear::where('id', $request->academic_year_id)
                ->where('institution_id', $user->institution_id)
                ->exists();
            if (!$validYear) {
                return response()->json([
                    'message' => 'El año académico especificado no pertenece a su institución.',
                ], 404);
            }
        }

        $query = Enrollment::with([
            'student.user',
            'section.course',
            'academicYear',
            'reportCards' => function ($q) use ($reportType, $periodId) {
                $q->where('report_type', $reportType);
                if ($reportType === 'PERIOD') {
                    $q->where('period_id', $periodId);
                }
            }
        ]);

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->filled('course_id')) {
            $sectionIdsForCourse = \App\Models\Section::where('course_id', $request->course_id)->pluck('id');
            $query->whereIn('section_id', $sectionIdsForCourse);
        }

        if ($request->filled('section_id')) {
            $query->where('section_id', $request->section_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            // join users table to filter by name efficiently
            $query->join('students', 'enrollments.student_id', '=', 'students.id')
                  ->join('users', 'students.user_id', '=', 'users.id')
                  ->where(function ($q) use ($search) {
                      $q->where('users.first_name', 'like', "%{$search}%")
                        ->orWhere('users.last_name', 'like', "%{$search}%");
                  })->select('enrollments.*');
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user->isAdmin()) {
            $teacherId = $user->teacher?->id;
            $assignedSectionIds = \App\Models\AcademicAssignment::where('teacher_id', $teacherId)
                ->pluck('section_id');

            $directedSectionIds = \App\Models\Section::where('director_teacher_id', $teacherId)
                ->when($user->institution_id !== null, fn ($q) => $q->where('institution_id', $user->institution_id))
                ->pluck('id');

            $allowedSectionIds = $assignedSectionIds->merge($directedSectionIds)->unique()->filter()->values();

            $query->whereIn('enrollments.section_id', $allowedSectionIds);
        }

        $enrollments = $query->paginate(50);
        return \App\Http\Resources\EnrollmentReportCardResource::collection($enrollments);
    }

    public function show(ReportCard $reportCard)
    {
        $this->authorize('view', $reportCard);
        $reportCard->load(['enrollment.student.user', 'period', 'generatedBy']);
        return new ReportCardResource($reportCard);
    }

    /**
     * 1. Boletín por período de un estudiante
     */
    public function studentPeriod(Request $request, Enrollment $enrollment, Period $period)
    {
        // Verificar que el usuario autenticado puede generar/ver el boletin de este enrollment
        $this->authorize('create', [ReportCard::class, $enrollment]);

        // B-007: Validar que el período pertenezca al año académico de la matrícula
        if ($period->academic_year_id !== $enrollment->academic_year_id) {
            return response()->json([
                'message' => 'El período seleccionado no pertenece al año académico de la matrícula.',
                'errors' => ['period_id' => ['El período seleccionado no pertenece al año académico de la matrícula.']]
            ], 422);
        }

        try {
            $preview = $request->boolean('preview');
            $result = $this->reportCardService->generateForStudent(
                $enrollment->id, 
                $period->id, 
                ReportType::PERIOD, 
                $preview, 
                Auth::user()
            );

            if ($preview) {
                return response($result, 200)
                    ->header('Content-Type', 'application/pdf')
                    ->header('Content-Disposition', 'inline; filename="preview.pdf"');
            }

            return response()->json([
                'message' => 'Boletín de periodo generado correctamente.',
                'data' => new ReportCardResource($result)
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * 2. Boletín final de un estudiante
     */
    public function studentFinal(Request $request, Enrollment $enrollment)
    {
        $this->authorize('create', [ReportCard::class, $enrollment]);

        try {
            $preview = $request->boolean('preview');
            $result = $this->reportCardService->generateForStudent(
                $enrollment->id, 
                null, 
                ReportType::FINAL, 
                $preview, 
                Auth::user()
            );

            if ($preview) {
                return response($result, 200)
                    ->header('Content-Type', 'application/pdf')
                    ->header('Content-Disposition', 'inline; filename="preview.pdf"');
            }

            return response()->json([
                'message' => 'Boletín final generado correctamente.',
                'data' => new ReportCardResource($result)
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * 3. Todos los boletines de un período para una sección
     */
    public function sectionPeriod(Section $section, Period $period): JsonResponse
    {
        $this->authorize('createSection', [ReportCard::class, $section]);

        // B-007: Validar que el período pertenezca al año académico de la sección
        if ($period->academic_year_id !== $section->academic_year_id) {
            return response()->json([
                'message' => 'El período seleccionado no pertenece al año académico de la sección.',
                'errors' => ['period_id' => ['El período seleccionado no pertenece al año académico de la sección.']]
            ], 422);
        }

        try {
            $results = $this->reportCardService->generateForSection(
                $section->id, 
                $period->id, 
                ReportType::PERIOD, 
                Auth::user()
            );
            return response()->json([
                'message' => count($results) . ' boletines de periodo generados para la sección.',
                'count' => count($results)
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * 4. Todos los boletines finales para una sección
     */
    public function sectionFinal(Section $section): JsonResponse
    {
        $this->authorize('createSection', [ReportCard::class, $section]);

        try {
            $results = $this->reportCardService->generateForSection(
                $section->id, 
                null, 
                ReportType::FINAL, 
                Auth::user()
            );
            return response()->json([
                'message' => count($results) . ' boletines finales generados para la sección.',
                'count' => count($results)
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function download(ReportCard $reportCard)
    {
        $this->authorize('view', $reportCard);

        if (!$reportCard->report_path || !Storage::disk('local')->exists($reportCard->report_path)) {
            abort(404, 'Archivo del boletín no encontrado.');
        }

        // El archivo está en storage/app/private/ (disco local, acceso privado).
        // Se sirve a través de este endpoint autenticado — nunca por URL directa.
        $absolutePath = Storage::disk('local')->path($reportCard->report_path);
        $fileName = basename($absolutePath);

        return response()->download($absolutePath, $fileName, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }
}
