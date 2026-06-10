<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicAssignmentRequest;
use App\Http\Requests\UpdateAcademicAssignmentRequest;
use App\Models\AcademicAssignment;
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
     */
    public function index(Request $request, int $yearId): JsonResponse
    {
        $assignments = $this->service->listForYear($yearId, $request->only([
            'teacher_id',
            'section_id',
            'course_subject_id',
        ]));

        return response()->json($assignments);
    }

    /**
     * POST /academic-years/{yearId}/assignments
     */
    public function store(StoreAcademicAssignmentRequest $request, int $yearId): JsonResponse
    {
        $data = array_merge($request->validated(), ['academic_year_id' => $yearId]);

        $assignment = $this->service->create($data);

        return response()->json(
            $this->service->findWithActivities($assignment->id),
            201
        );
    }

    /**
     * GET /assignments/{assignment}
     */
    public function show(AcademicAssignment $assignment): JsonResponse
    {
        return response()->json(
            $this->service->findWithActivities($assignment->id)
        );
    }

    /**
     * PUT /assignments/{assignment}
     */
    public function update(UpdateAcademicAssignmentRequest $request, AcademicAssignment $assignment): JsonResponse
    {
        $updated = $this->service->update($assignment, $request->validated());

        return response()->json($updated);
    }

    /**
     * DELETE /assignments/{assignment}
     * Desactiva la asignación (soft delete).
     */
    public function destroy(AcademicAssignment $assignment): JsonResponse
    {
        $this->service->deactivate($assignment);

        return response()->json(['message' => 'Asignación desactivada correctamente.']);
    }
}