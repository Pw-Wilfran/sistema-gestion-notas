<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateReportCardRequest;
use App\Http\Resources\ReportCardResource;
use App\Models\ReportCard;
use App\Services\ReportCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class ReportCardController extends Controller
{
    protected ReportCardService $reportCardService;

    public function __construct(ReportCardService $reportCardService)
    {
        $this->reportCardService = $reportCardService;
    }

    public function index(): AnonymousResourceCollection
    {
        $reportCards = ReportCard::with(['enrollment', 'period', 'generatedBy'])->latest()->paginate(20);
        return ReportCardResource::collection($reportCards);
    }

    public function show(ReportCard $reportCard): ReportCardResource
    {
        return new ReportCardResource($reportCard->load(['enrollment', 'period', 'generatedBy']));
    }

    public function generate(GenerateReportCardRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $user = Auth::user();

            $reportCard = $this->reportCardService->generate(
                $data['enrollment_id'],
                $data['period_id'] ?? null,
                $data['report_type'],
                $user
            );

            return response()->json([
                'message' => 'Report card generated successfully.',
                'data' => new ReportCardResource($reportCard->load(['enrollment', 'period', 'generatedBy']))
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function download(ReportCard $reportCard): \Symfony\Component\HttpFoundation\Response
    {
        if (!$reportCard->report_path || !Storage::exists($reportCard->report_path)) {
            abort(404, 'Report card file not found.');
        }

        return Storage::download($reportCard->report_path);
    }

    public function regenerate(ReportCard $reportCard): JsonResponse
    {
        try {
            $user = Auth::user();
            $reportCard = $this->reportCardService->regenerate($reportCard, $user);

            return response()->json([
                'message' => 'Report card regenerated successfully.',
                'data' => new ReportCardResource($reportCard->load(['enrollment', 'period', 'generatedBy']))
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function generateForSection(Request $request, int $sectionId): JsonResponse
    {
        $request->validate([
            'period_id' => 'required|exists:periods,id',
        ]);

        try {
            $user = Auth::user();
            $results = $this->reportCardService->generateForSection(
                $sectionId,
                $request->period_id,
                $user
            );

            return response()->json([
                'message' => 'Report cards generated.',
                'success_count' => count($results['success']),
                'failed_count' => count($results['failed']),
                'data' => [
                    'success' => ReportCardResource::collection($results['success']),
                    'failed' => $results['failed'],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function generateFinalForSection(int $sectionId): JsonResponse
    {
        try {
            $user = Auth::user();
            $results = $this->reportCardService->generateFinalForSection(
                $sectionId,
                $user
            );

            return response()->json([
                'message' => 'Final report cards generated.',
                'success_count' => count($results['success']),
                'failed_count' => count($results['failed']),
                'data' => [
                    'success' => ReportCardResource::collection($results['success']),
                    'failed' => $results['failed'],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
