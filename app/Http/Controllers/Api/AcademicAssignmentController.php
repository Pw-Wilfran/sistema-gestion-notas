<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicAssignmentRequest;
use App\Http\Requests\UpdateAcademicAssignmentRequest;
use App\Http\Resources\AcademicAssignmentListResource;
use App\Http\Resources\AcademicAssignmentResource;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Services\AcademicAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicAssignmentController extends Controller
{
    public function __construct(
        private readonly AcademicAssignmentService $service
    ) {}

    /**
     * GET /academic-years/{yearId}/assignments
     * Lista todas las asignaciones activas de un año académico.
     * Devuelve una respuesta plana con metadatos del año y filtros activos.
     */
    public function index(Request $request, int $yearId)
    {
        $this->authorize('viewAny', AcademicAssignment::class);

        $filters = $request->only(['teacher_id', 'section_id', 'course_subject_id', 'search', 'is_active']);

        /** @var \App\Models\User $user */
        $user = $request->user();
        
        if (!$user->isAdmin()) {
            // Fuerza a que el docente solo pueda listar sus propias asignaciones
            $filters['teacher_id'] = $user->teacher?->id;
        }

        $academicYear = AcademicYear::select('id', 'year')->findOrFail($yearId);
        $perPage = $request->integer('per_page', 15);

        $assignments = $this->service->listForYear($yearId, $filters, $perPage);

        return AcademicAssignmentListResource::collection($assignments)->additional([
            'academic_year' => [
                'id'   => $academicYear->id,
                'year' => $academicYear->year,
            ],
            'filters' => [
                'teacher_id'       => $filters['teacher_id']        ?? null,
                'section_id'       => $filters['section_id']        ?? null,
                'course_subject_id'=> $filters['course_subject_id'] ?? null,
                'search'           => $filters['search']            ?? null,
                'is_active'        => $filters['is_active']         ?? null,
            ],
        ]);
    }

    /**
     * POST /academic-years/{yearId}/assignments
     */
    public function store(StoreAcademicAssignmentRequest $request, int $yearId): JsonResponse
    {
        $this->authorize('create', AcademicAssignment::class);

        $data = array_merge($request->validated(), ['academic_year_id' => $yearId]);

        $assignment = $this->service->create($data, $request->user()->institution_id);

        return response()->json(
            new AcademicAssignmentResource($this->service->findForDashboard($assignment->id)),
            201
        );
    }

    /**
     * GET /assignments/{assignment}
     */
    public function show(AcademicAssignment $assignment): JsonResponse
    {
        $this->authorize('view', $assignment);

        return response()->json(
            new AcademicAssignmentResource($this->service->findForDashboard($assignment->id))
        );
    }

    /**
     * PUT /assignments/{assignment}
     */
    public function update(UpdateAcademicAssignmentRequest $request, AcademicAssignment $assignment): JsonResponse
    {
        $this->authorize('update', $assignment);

        $updated = $this->service->update($assignment, $request->validated(), $request->user()->institution_id);

        return response()->json(
            new AcademicAssignmentResource($this->service->findForDashboard($updated->id))
        );
    }

    /**
     * DELETE /assignments/{assignment}
     * Desactiva la asignación (soft delete).
     */
    public function destroy(AcademicAssignment $assignment): JsonResponse
    {
        $this->authorize('delete', $assignment);

        $this->service->deactivate($assignment);

        return response()->json(['message' => 'Asignación desactivada correctamente.']);
    }
}