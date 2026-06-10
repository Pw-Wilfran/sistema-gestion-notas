<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Teacher;
use App\Http\Resources\TeacherResource;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use App\Services\TeacherService;
use App\Models\User;

class TeacherController extends Controller
{

    public function __construct(
        private TeacherService $teacherService,
    ){}

    /**
     * GET /api/teachers
     * Filtros: search (nombre, apellido, documento), is_active
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $teachers = Teacher::query()
            ->with('user')
            ->when($request->filled('search'), fn ($q) =>
                $q->where('document', 'like', "%{$request->search}%")
                    ->orWhereHas('user', fn ($q2) =>
                        $q2->where('first_name', 'like', "%{$request->search}%")
                            ->orWhere('last_name',  'like', "%{$request->search}%")
                            ->orWhere('email',      'like', "%{$request->search}%")))
            ->when($request->filled('is_active'), fn ($q) =>
                $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            ->orderBy(
                User::select('last_name')
                    ->whereColumn('id', 'teachers.user_id')
                    ->limit(1)
            )
            ->paginate($request->integer('per_page', 15));
 
        return TeacherResource::collection($teachers);
    }
 
    /**
     * POST /api/people/teachers
     * Crea usuario + docente en una sola transacción.
     */
    public function store(StoreTeacherRequest $request): JsonResponse
    {
        $teacher = $this->teacherService
            ->create($request->validated());
 
        return response()->json(
            new TeacherResource($teacher->load('user')),
            201
        );
    }
 
    /**
     * GET /api/teachers/{teacher}
     */
    public function show(Teacher $teacher): TeacherResource
    {
        return new TeacherResource($teacher->load('user'));
    }
 
    /**
     * PUT /api/teachers/{teacher}
     * Actualiza usuario + docente en una sola transacción.
     */
    public function update(UpdateTeacherRequest $request, Teacher $teacher): TeacherResource
    {
        $teacher = $this->teacherService
            ->update($teacher, $request->validated());

        return new TeacherResource($teacher);
    }
 
    /**
     * DELETE /api/teachers/{teacher}
     */
    public function destroy(Teacher $teacher): JsonResponse
    {
        if ($teacher->academicAssignments()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un docente con asignaciones académicas activas.',
            ], 422);
        }
 
        DB::transaction(function () use ($teacher) {
            $user = $teacher->user;
            $teacher->delete();
            $user->delete();
        });
 
        return response()->json(['message' => 'Docente eliminado correctamente.']);
    }
 
    /**
     * PATCH /api/teachers/{teacher}/toggle
     */
    public function toggle(Teacher $teacher): TeacherResource
    {
        $teacher = $this->teacherService->toggle($teacher);
 
        return new TeacherResource($teacher);
    }
}
