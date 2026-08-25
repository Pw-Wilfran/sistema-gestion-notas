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
        $request->validate([
            'report_type' => 'required|in:PERIOD,FINAL',
            'period_id' => 'required_if:report_type,PERIOD',
        ]);

        $reportType = $request->report_type;
        $periodId = $request->period_id;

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
            $query->whereHas('section', function ($q) use ($request) {
                $q->where('course_id', $request->course_id);
            });
        }

        if ($request->filled('section_id')) {
            $query->where('section_id', $request->section_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('student.user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%");
            });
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
