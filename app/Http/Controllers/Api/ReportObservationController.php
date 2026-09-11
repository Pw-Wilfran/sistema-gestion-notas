<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportObservationRequest;
use App\Http\Requests\UpdateReportObservationRequest;
use App\Http\Resources\ReportObservationResource;
use App\Models\ReportObservation;
use App\Services\ReportObservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReportObservationController extends Controller
{
    protected ReportObservationService $service;

    public function __construct(ReportObservationService $service)
    {
        $this->service = $service;
    }

    /**
     * GET /api/report-observations
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ReportObservation::class);
        $observations = ReportObservation::with(['enrollment.student.user', 'period', 'teacher.user', 'courseSubject.subject'])
            ->whereHas('enrollment', function ($q) use ($request) {
                $q->where('institution_id', $request->user()->institution_id);
            })
            ->when($request->enrollment_id, fn($q) => $q->where('enrollment_id', $request->enrollment_id))
            ->when($request->period_id, fn($q) => $q->where('period_id', $request->period_id))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->latest()
            ->paginate($request->per_page ?? 15);

        return ReportObservationResource::collection($observations);
    }

    /**
     * POST /api/report-observations
     */
    public function store(StoreReportObservationRequest $request): JsonResponse
    {
        $this->authorize('create', ReportObservation::class);
        try {
            $data = $request->validated();
            if ($request->user()->isTeacher()) {
                $data['teacher_id'] = $request->user()->teacher->id;
            }
            $observation = $this->service->create($data);
            return response()->json(new ReportObservationResource($observation->load(['enrollment.student.user', 'period', 'teacher.user', 'courseSubject.subject'])), 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/report-observations/{report_observation}
     */
    public function show(ReportObservation $reportObservation): ReportObservationResource
    {
        $this->authorize('view', $reportObservation);
        return new ReportObservationResource($reportObservation->load(['enrollment.student.user', 'period', 'teacher.user', 'courseSubject.subject']));
    }

    /**
     * PUT /api/report-observations/{report_observation}
     */
    public function update(UpdateReportObservationRequest $request, ReportObservation $reportObservation): JsonResponse
    {
        $this->authorize('update', $reportObservation);
        try {
            $observation = $this->service->update($reportObservation, $request->validated());
            return response()->json(new ReportObservationResource($observation->load(['enrollment.student.user', 'period', 'teacher.user', 'courseSubject.subject'])));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * DELETE /api/report-observations/{report_observation}
     */
    public function destroy(ReportObservation $reportObservation): JsonResponse
    {
        $this->authorize('delete', $reportObservation);
        $this->service->delete($reportObservation);
        return response()->json(['message' => 'Observación eliminada correctamente.']);
    }
}
