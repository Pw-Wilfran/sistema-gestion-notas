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

    public function index()
    {
        $reportCards = ReportCard::with(['enrollment.student.user', 'period', 'generatedBy'])
            ->latest()
            ->paginate(20);
        return ReportCardResource::collection($reportCards);
    }

    /**
     * 1. Boletín por período de un estudiante
     */
    public function studentPeriod(Request $request, Enrollment $enrollment, Period $period)
    {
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
        if (!$reportCard->report_path || !Storage::exists($reportCard->report_path)) {
            abort(404, 'Archivo del boletín no encontrado.');
        }
        return Storage::download($reportCard->report_path);
    }
}
