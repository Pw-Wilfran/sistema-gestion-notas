<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Http\Requests\SyncGuardiansRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Services\StudentService;

class StudentController extends Controller
{

    public function __construct(
        protected StudentService $studentService
    ) {}

    /**
     * GET /api/students
     * Filtros: search, is_active, guardian_id
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Student::class);

        $students = Student::query()
            ->with('user')
            ->when($request->filled('search'), fn ($q) =>
                $q->where('document', 'like', "%{$request->search}%")
                    ->orWhereHas('user', fn ($u) =>
                        $u->where('first_name', 'like', "%{$request->search}%")
                        ->orWhere('last_name',  'like', "%{$request->search}%")
                        ->orWhere('email',      'like', "%{$request->search}%")))
            ->when($request->filled('is_active'), fn ($q) =>
                $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            ->when($request->filled('guardian_id'), fn ($q) =>
                $q->whereHas('guardians', fn ($g) =>
                    $g->where('guardians.id', $request->guardian_id)))
            ->orderBy(
                User::select('last_name')
                    ->whereColumn('id', 'students.user_id')
                    ->limit(1)
            )
            ->paginate($request->integer('per_page', 15));
 
        return StudentResource::collection($students);
    }
 
    /**
     * POST /api/students
     * Crea usuario + estudiante en una transacción.
     */
    public function store(StoreStudentRequest $request): JsonResponse
    {
        $this->authorize('create', Student::class);

        $student = $this->studentService
            ->create($request->validated());

        return response()->json(
            new StudentResource($student->load('user')),
            201
        );
    }
 
    /**
     * GET /api/students/{student}
     */
    public function show(Student $student): StudentResource
    {
        $this->authorize('view', $student);

        return new StudentResource(
            $student->load(['user', 'guardians.user'])
        );
    }
 
    /**
     * PUT /api/students/{student}
     */
    public function update(UpdateStudentRequest $request, Student $student): StudentResource 
    {
        $this->authorize('update', $student);

        $student = $this->studentService
            ->update($student, $request->validated());

        return new StudentResource($student);
    }

    /**
     * DELETE /api/students/{student}
     */
    public function destroy(Student $student): JsonResponse
    {
        if ($student->enrollments()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un estudiante con matrículas registradas.',
            ], 422);
        }

        DB::transaction(function () use ($student) {
            $user = $student->user;
            $student->guardians()->detach();
            $student->delete();
            $user->delete();
        });

        return response()->json(['message' => 'Estudiante eliminado correctamente.']);
    }

    /**
     * PATCH /api/students/{student}/toggle
     */
    public function toggle(Student $student): StudentResource
    {
        $this->authorize('toggle', $student);

        $student = $this->studentService
            ->toggle($student);

        return new StudentResource($student);
    }

    /**
     * PUT /api/students/{student}/guardians
     * Sincroniza los acudientes del estudiante (student_guardian).
     * Permite marcar uno como principal (is_primary).
     */
    public function syncGuardians(
    SyncGuardiansRequest $request,
    Student $student
    ): StudentResource {
        $this->authorize('syncGuardians', $student);

        $student = $this->studentService
            ->syncGuardians(
                $student,
                $request->validated()['guardians']
            );

        return new StudentResource($student);
    }
}
