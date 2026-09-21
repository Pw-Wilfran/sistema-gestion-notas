<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Http\Requests\UpdateEnrollmentRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;

class EnrollmentController extends Controller
{
    public function __construct(
        private EnrollmentService $service
    ) {}

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /academic-years/{academic_year}/enrollments
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Listado de matrículas del año académico.
     * Soporta filtros: ?section_id=, ?status=, ?search=
     *
     * Devuelve: academic_year + filters + summary + data[] (con permissions por item).
     */
    public function index(AcademicYear $academicYear): JsonResponse
    {
        $this->authorize('viewAny', Enrollment::class);

        $sectionId = request('section_id');
        $courseId  = request('course_id');
        $status    = request('status');
        $search    = request('search');

        $query = Enrollment::where('academic_year_id', $academicYear->id)
            ->with(['student.user', 'section.course'])
            ->withCount([
                'grades',
                'attendances',
                'periodResults',
                'finalSubjectResults',
                'finalResult',
                'reportCards',
                'recoveries',
                'reportObservations',
            ])
            ->when($sectionId, fn($q) => $q->where('section_id', $sectionId))
            ->when($courseId,  fn($q) => $q->whereHas('section', fn($q) => $q->where('course_id', $courseId)))
            ->when($status,    fn($q) => $q->where('status', $status))
            ->when($search, fn($q) => $q->whereHas('student', function ($sq) use ($search) {
                $sq->where('document', 'like', "%{$search}%")
                   ->orWhereHas('user', function ($uq) use ($search) {
                       $concat = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite'
                           ? "first_name || ' ' || last_name"
                           : "CONCAT(first_name, ' ', last_name)";

                       $uq->where('first_name', 'like', "%{$search}%")
                          ->orWhere('last_name', 'like', "%{$search}%")
                          ->orWhereRaw("{$concat} LIKE ?", ["%{$search}%"]);
                   });
            }))
            ->orderBy('list_number');

        $enrollments = $query->get();

        // Summary calculado en backend
        $summary = [
            'total'     => $enrollments->count(),
            'active'    => $enrollments->where('status', 'ACTIVE')->count(),
            'withdrawn' => $enrollments->where('status', 'WITHDRAWN')->count(),
        ];

        $data = $enrollments->map(
            fn(Enrollment $enrollment) => (new EnrollmentResource($enrollment))->toArray(request())
        );

        return response()->json([
            'academic_year' => [
                'id'     => $academicYear->id,
                'year'   => $academicYear->year,
                'status' => $academicYear->status,
            ],
            'meta' => [
                'can_create' => $academicYear->status === 'ACTIVE',
            ],
            'filters' => [
                'section_id' => $sectionId ? (int) $sectionId : null,
                'course_id'  => $courseId  ? (int) $courseId  : null,
                'status'     => $status,
                'search'     => $search,
            ],
            'summary' => $summary,
            'data'    => $data,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /academic-years/{academic_year}/enrollments
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Crea una matrícula. El año académico viene de la ruta.
     * Genera automáticamente los EnrollmentSubjects.
     */
    public function store(StoreEnrollmentRequest $request, AcademicYear $academicYear): JsonResponse
    {
        $this->authorize('create', Enrollment::class);

        $enrollment = $this->service->create($request->validated(), $academicYear);

        return response()->json(
            (new EnrollmentResource($enrollment->load(['student.user', 'section.course'])))->toArray(request()),
            201
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /enrollments/{enrollment}
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Detalle completo: datos del estudiante + sección + año + materias + permissions.
     */
    public function show(Enrollment $enrollment): JsonResponse
    {
        $this->authorize('view', $enrollment);

        $enrollment->load([
            'student.user',
            'student.guardians.user',
            'section.course',
            'academicYear',
            'enrollmentSubjects.courseSubject.subject',
        ]);
        $enrollment->loadCount([
            'grades',
            'attendances',
            'periodResults',
            'finalSubjectResults',
            'finalResult',
            'reportCards',
            'recoveries',
            'reportObservations',
        ]);

        return response()->json(
            (new EnrollmentResource($enrollment))->withDetails()->toArray(request())
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PUT /enrollments/{enrollment}
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Edita campos permitidos: section_id, enrollment_date, observations, status.
     * Nunca permite cambiar student_id ni academic_year_id.
     */
    public function update(UpdateEnrollmentRequest $request, Enrollment $enrollment): JsonResponse
    {
        $this->authorize('update', $enrollment);

        $enrollment = $this->service->update($enrollment, $request->validated());

        return response()->json(
            (new EnrollmentResource($enrollment->load(['student.user', 'section.course'])))->toArray(request())
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  DELETE /enrollments/{enrollment}
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Elimina la matrícula SOLO si no tiene datos académicos (notas, asistencia).
     * Si ya tiene historia, usar /withdraw en su lugar.
     */
    public function destroy(Enrollment $enrollment): JsonResponse
    {
        $this->authorize('delete', $enrollment);

        if (!$this->service->canDelete($enrollment)) {
            return response()->json([
                'message' => 'No se puede eliminar esta matrícula porque tiene información académica registrada. Use la opción de retiro en su lugar.',
            ], 422);
        }

        $enrollment->enrollmentSubjects()->delete();
        $enrollment->delete();

        return response()->json([
            'message' => 'Matrícula eliminada correctamente.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /enrollments/{enrollment}/withdraw
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Retira un estudiante (ACTIVE → WITHDRAWN).
     * Más seguro que eliminar: mantiene el historial académico intacto.
     */
    public function withdraw(Enrollment $enrollment): JsonResponse
    {
        $this->authorize('update', $enrollment);

        $enrollment = $this->service->withdraw($enrollment);

        return response()->json([
            'message'    => 'Estudiante retirado correctamente.',
            'enrollment' => (new EnrollmentResource($enrollment->load(['student.user', 'section.course'])))->toArray(request()),
        ]);
    }
}
