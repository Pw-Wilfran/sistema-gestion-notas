<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportObservationRequest;
use App\Http\Requests\UpdateReportObservationRequest;
use App\Http\Resources\ReportObservationResource;
use App\Models\Enrollment;
use App\Models\Period;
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
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'El recurso solicitado no fue encontrado.'], 404);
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
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'El recurso solicitado no fue encontrado.'], 404);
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

    /**
     * GET /api/report-observations/student/{enrollment}/period/{period}
     *
     * Consulta segura de la observación general de un estudiante para un período específico.
     */
    public function getGeneralObservation(Request $request, Enrollment $enrollment, Period $period): JsonResponse
    {
        $user = $request->user();

        // 1. Pertenencia institucional defensiva
        if ((int) $enrollment->institution_id !== (int) $user->institution_id ||
            (int) $period->institution_id !== (int) $user->institution_id) {
            abort(404, 'Recurso no encontrado.');
        }

        // 2. Coherencia académica: el período debe pertenecer al año lectivo de la matrícula
        if ((int) $period->academic_year_id !== (int) $enrollment->academic_year_id) {
            return response()->json([
                'message' => 'El periodo seleccionado no pertenece al año académico de la matrícula.'
            ], 422);
        }

        // 3. Autorización: solo el administrador o el director actual de la sección del estudiante
        if (!$user->isAdmin()) {
            if (!$user->isTeacher() || !$user->teacher) {
                return response()->json([
                    'message' => 'No tiene autorización para consultar observaciones de esta sección.'
                ], 403);
            }

            $section = $enrollment->section;
            if (!$section || (int) $section->director_teacher_id !== (int) $user->teacher->id) {
                return response()->json([
                    'message' => 'Solo el director de grupo de la sección o un administrador puede consultar esta observación.'
                ], 403);
            }
        }

        // 4. Búsqueda exclusiva de observación general (course_subject_id es null)
        $observation = ReportObservation::where('enrollment_id', $enrollment->id)
            ->where('period_id', $period->id)
            ->whereNull('course_subject_id')
            ->first();

        if (!$observation) {
            return response()->json([
                'data' => null
            ]);
        }

        return response()->json([
            'data' => new ReportObservationResource($observation->load(['enrollment.student.user', 'period', 'teacher.user']))
        ]);
    }
}
