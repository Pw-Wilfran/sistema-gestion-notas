<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRotationGroupRequest;
use App\Http\Requests\UpdateRotationGroupRequest;
use App\Http\Resources\RotationGroupResource;
use App\Models\RotationGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Request;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Services\Academic\RotationService;
use Illuminate\Support\Facades\DB;

class RotationGroupController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', RotationGroup::class);

        $query = RotationGroup::with(['section']);

        if ($request->filled('section_id')) {
            $query->where('section_id', $request->integer('section_id'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = $request->integer('per_page', 20);
        $groups = $query->latest()->paginate($perPage);

        return RotationGroupResource::collection($groups);
    }

    public function store(StoreRotationGroupRequest $request): RotationGroupResource
    {
        $this->authorize('create', RotationGroup::class);

        $group = RotationGroup::create($request->validated());

        return new RotationGroupResource($group->load(['section']));
    }

    public function show(RotationGroup $rotationGroup): RotationGroupResource
    {
        $this->authorize('view', $rotationGroup);

        return new RotationGroupResource($rotationGroup->load(['section']));
    }

    public function update(UpdateRotationGroupRequest $request, RotationGroup $rotationGroup): RotationGroupResource
    {
        $this->authorize('update', $rotationGroup);

        $rotationGroup->update($request->validated());

        return new RotationGroupResource($rotationGroup->load(['section']));
    }

    public function destroy(RotationGroup $rotationGroup): JsonResponse
    {
        $this->authorize('delete', $rotationGroup);

        if ($rotationGroup->academicAssignments()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un grupo de rotación con asignaciones académicas vinculadas.',
            ], 422);
        }

        if ($rotationGroup->rotationGroupSubjects()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un grupo de rotación con materias asociadas.',
            ], 422);
        }

        if ($rotationGroup->enrollmentRotationGroups()->where('is_active', true)->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un grupo de rotación con estudiantes asignados.',
            ], 422);
        }

        $rotationGroup->delete();

        return response()->json(['message' => 'Rotation group deleted successfully.'], 200);
    }

    public function toggle(RotationGroup $rotationGroup): RotationGroupResource
    {
        $this->authorize('toggle', $rotationGroup);

        $rotationGroup->update(['is_active' => !$rotationGroup->is_active]);

        return new RotationGroupResource($rotationGroup->fresh()->load(['section']));
    }

    public function executeRotation(
        \App\Http\Requests\RotateGroupRequest $request,
        RotationGroup $rotationGroup,
        \App\Services\Academic\RotationService $rotationService
    ): JsonResponse {
        $this->authorize('rotate', $rotationGroup);

        $result = $rotationService->applyRotation(
            $rotationGroup->id,
            $request->validated('period_id'),
            $request->validated('course_subject_id')
        );

        return response()->json($result);
    }

    public function getGroupStudents(RotationGroup $rotationGroup): JsonResponse
    {
        $this->authorize('viewStudents', $rotationGroup);

        // Obtener todos los enrollments de la sección del grupo de rotación
        $sectionEnrollments = Enrollment::with('student.user')
            ->where('section_id', $rotationGroup->section_id)
            ->where('is_active', true)
            ->get();

        // Obtener los enrollment_ids actualmente asignados a este grupo
        $assignedEnrollmentIds = $rotationGroup->enrollmentRotationGroups()
            ->where('is_active', true)
            ->pluck('enrollment_id')
            ->toArray();

        // Obtener enrollment_ids asignados a OTROS grupos de rotación activos en la misma sección
        $otherGroupEnrollmentIds = EnrollmentRotationGroup::where('rotation_group_id', '!=', $rotationGroup->id)
            ->where('is_active', true)
            ->whereHas('rotationGroup', function ($q) use ($rotationGroup) {
                $q->where('section_id', $rotationGroup->section_id)
                  ->where('is_active', true);
            })
            ->pluck('enrollment_id')
            ->toArray();

        $available = [];
        $assigned = [];

        foreach ($sectionEnrollments as $enrollment) {
            $studentData = [
                'enrollment_id' => $enrollment->id,
                'first_name' => $enrollment->student->user->first_name ?? '',
                'last_name' => $enrollment->student->user->last_name ?? '',
                'document_number' => $enrollment->student->document,
            ];

            if (in_array($enrollment->id, $assignedEnrollmentIds)) {
                $assigned[] = $studentData;
            } elseif (!in_array($enrollment->id, $otherGroupEnrollmentIds)) {
                $available[] = $studentData;
            }
        }

        return response()->json([
            'available' => $available,
            'assigned' => $assigned
        ]);
    }

    public function syncGroupStudents(
        Request $request,
        RotationGroup $rotationGroup,
        RotationService $rotationService
    ): JsonResponse {
        $this->authorize('syncStudents', $rotationGroup);

        $validated = $request->validate([
            'enrollment_ids' => 'required|array',
            'enrollment_ids.*' => 'integer|exists:enrollments,id'
        ]);

        $enrollmentIds = array_unique($validated['enrollment_ids']);

        // Validar explícitamente:
        // 1. Misma institución del grupo
        // 2. Misma sección del grupo
        // 3. Mismo año académico de la sección
        // 4. Matrícula activa
        $validCount = Enrollment::where('institution_id', $rotationGroup->institution_id)
            ->where('section_id', $rotationGroup->section_id)
            ->where('academic_year_id', $rotationGroup->section->academic_year_id)
            ->where('is_active', true)
            ->whereIn('id', $enrollmentIds)
            ->count();

        if ($validCount !== count($enrollmentIds)) {
            return response()->json([
                'message' => 'Algunos estudiantes enviados no pertenecen a la sección y año de este grupo o no están activos.'
            ], 422);
        }

        // H-E-12: Validar exclusividad en la misma sección (no permitir pertenecer a 2 grupos activos simultáneos)
        $conflictingEnrollmentIds = EnrollmentRotationGroup::where('rotation_group_id', '!=', $rotationGroup->id)
            ->where('is_active', true)
            ->whereIn('enrollment_id', $enrollmentIds)
            ->whereHas('rotationGroup', function ($q) use ($rotationGroup) {
                $q->where('section_id', $rotationGroup->section_id)
                  ->where('is_active', true);
            })
            ->pluck('enrollment_id')
            ->toArray();

        if (!empty($conflictingEnrollmentIds)) {
            return response()->json([
                'message' => 'Uno o más estudiantes ya pertenecen a otro grupo de rotación activo en esta misma sección.',
                'conflicting_enrollment_ids' => $conflictingEnrollmentIds,
            ], 422);
        }

        DB::transaction(function () use ($rotationGroup, $enrollmentIds, $rotationService) {
            // Sincronizar: eliminar los que ya no están, y crear/actualizar los que están
            $currentGroupEnrollments = $rotationGroup->enrollmentRotationGroups()->get();

            // Marcar como inactivos o eliminar los que no vinieron en el array
            foreach ($currentGroupEnrollments as $groupEnrollment) {
                if (!in_array($groupEnrollment->enrollment_id, $enrollmentIds)) {
                    $groupEnrollment->delete(); // O podríamos hacer update(['is_active' => false])
                }
            }

            // Agregar los nuevos o asegurarse de que estén activos
            foreach ($enrollmentIds as $id) {
                EnrollmentRotationGroup::updateOrCreate(
                    [
                        'rotation_group_id' => $rotationGroup->id,
                        'enrollment_id' => $id
                    ],
                    [
                        'is_active' => true
                    ]
                );
            }

            // Reconciliar las materias de rotación para los estudiantes asignados al grupo
            $rotationService->syncGroupEnrollmentSubjects($rotationGroup, $enrollmentIds);
        });

        return response()->json([
            'message' => 'Estudiantes sincronizados correctamente.'
        ]);
    }

    /**
     * Retorna el estado real de rotación por período para el grupo de rotación.
     */
    public function getPeriodsStatus(RotationGroup $rotationGroup): JsonResponse
    {
        $this->authorize('view', $rotationGroup);

        $section = $rotationGroup->section;
        if (!$section || !$section->academic_year_id) {
            return response()->json(['data' => []], 200);
        }

        $periods = \App\Models\Period::where('academic_year_id', $section->academic_year_id)
            ->orderBy('number')
            ->get();

        $groupEnrollmentIds = $rotationGroup->enrollmentRotationGroups()
            ->where('is_active', true)
            ->pluck('enrollment_id');

        $rotationGroupSubjects = $rotationGroup->rotationGroupSubjects()
            ->with('courseSubject.subject')
            ->get();

        $result = [];

        foreach ($periods as $period) {
            $activeES = \App\Models\EnrollmentSubject::whereIn('enrollment_id', $groupEnrollmentIds)
                ->where('period_id', $period->id)
                ->where('type', 'ROTATION')
                ->where('status', 'ENROLLED')
                ->where('is_active', true)
                ->with('courseSubject.subject')
                ->get();

            $uniqueCsIds = $activeES->pluck('course_subject_id')->unique();

            if ($activeES->isEmpty()) {
                $status = 'PENDING';
                $statusLabel = 'Pendiente';
                $csId = null;
                $subjectName = null;
                $rotationOrder = null;
                $isUniform = true;
                $distribution = [];
            } elseif ($uniqueCsIds->count() === 1) {
                $csId = $uniqueCsIds->first();
                $esFirst = $activeES->first();
                $subjectName = $esFirst->courseSubject?->subject?->name ?? ('Materia #' . $csId);
                $rgs = $rotationGroupSubjects->firstWhere('course_subject_id', $csId);
                $rotationOrder = $rgs?->rotation_order;
                $status = 'APPLIED';
                $statusLabel = 'Aplicada';
                $isUniform = true;
                $distribution = [
                    [
                        'course_subject_id' => $csId,
                        'subject_name'      => $subjectName,
                        'count'             => $activeES->count(),
                    ]
                ];
            } else {
                $status = 'MIXED';
                $statusLabel = 'Asignación no uniforme';
                $csId = null;
                $subjectName = 'Mixto';
                $rotationOrder = null;
                $isUniform = false;
                $distribution = $activeES->groupBy('course_subject_id')->map(function ($items, $idKey) {
                    return [
                        'course_subject_id' => (int) $idKey,
                        'subject_name'      => $items->first()->courseSubject?->subject?->name ?? ('Materia #' . $idKey),
                        'count'             => $items->count(),
                    ];
                })->values()->toArray();
            }

            $result[] = [
                'period_id'         => $period->id,
                'period_number'     => $period->number,
                'period_name'       => $period->name,
                'period_status'     => $period->status,
                'can_modify'        => $period->status !== 'CLOSED',
                'status'            => $status,
                'status_label'      => $statusLabel,
                'course_subject_id' => $csId,
                'subject_name'      => $subjectName,
                'rotation_order'    => $rotationOrder,
                'is_uniform'        => $isUniform,
                'enrolled_count'    => $activeES->count(),
                'total_students'    => $groupEnrollmentIds->count(),
                'distribution'      => $distribution,
            ];
        }

        return response()->json(['data' => $result]);
    }
}