<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkAttendanceRequest;
use App\Http\Resources\AttendanceDayResource;
use App\Http\Resources\AttendanceResource;
use App\Models\AcademicAssignment;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Period;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AttendanceController extends Controller
{
    protected AttendanceService $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * GET /api/assignments/{assignment}/attendances
     * Obtiene la asistencia de un día específico.
     */
    public function index(AcademicAssignment $assignment, Request $request)
    {
        Gate::authorize('viewAny', [Attendance::class, $assignment]);

        $date = $request->query('date');
        $periodId = $request->query('period_id');

        if (!$date) {
            return response()->json(['message' => 'El parámetro date es obligatorio.'], 422);
        }
        if (!$periodId) {
            return response()->json(['message' => 'El parámetro period_id es obligatorio.'], 422);
        }

        $period = Period::findOrFail($periodId);

        // Cargamos los estudiantes activos de esta asignación
        $enrollments = $assignment->getEnrollments($period->id);
        
        // Cargamos la asistencia para esa fecha
        $attendances = Attendance::where('assignment_id', $assignment->id)
            ->where('date', $date)
            ->get()
            ->keyBy('enrollment_id');

        // Asignamos la asistencia a cada matrícula en memoria
        $enrollments->each(function ($enrollment) use ($attendances) {
            $enrollment->setRelation('attendance', $attendances->get($enrollment->id));
        });

        return new AttendanceDayResource([
            'assignment' => $assignment->loadMissing(['teacher.user', 'courseSubject.subject']),
            'period'     => $period,
            'date'       => $date,
            'students'   => $enrollments,
        ]);
    }

    /**
     * GET /api/assignments/{assignment}/attendances/form
     * Genera el formulario con estudiantes, pre-cargando asistencia si existe.
     */
    public function form(AcademicAssignment $assignment, Request $request)
    {
        // En este caso, el comportamiento es idéntico a index porque AttendanceDayResource
        // ya maneja el caso de que la asistencia sea null, permitiendo a Angular pintar 
        // la tabla vacía o llena.
        return $this->index($assignment, $request);
    }

    /**
     * POST /api/assignments/{assignment}/attendances/bulk
     * Registra o actualiza masivamente la asistencia.
     */
    public function bulkStore(\App\Http\Requests\Api\AttendanceBulkRequest $request, AcademicAssignment $assignment): JsonResponse
    {
        Gate::authorize('createBulk', [Attendance::class, $assignment]);

        /** @var \App\Models\User $user */
        $user = $request->user();
        $institutionId = $user->institution_id;

        $count = $this->attendanceService->bulkStore(
            $assignment,
            $request->validated('period_id'),
            $request->validated('date'),
            $request->validated('attendances'),
            $user->id,
            $institutionId
        );

        return response()->json([
            'message' => "Se registraron {$count} asistencias correctamente."
        ]);
    }

    /**
     * GET /api/enrollments/{enrollment}/attendances
     * Historial de asistencia de un estudiante.
     */
    public function studentHistory(Enrollment $enrollment, Request $request)
    {
        $this->authorize('view', $enrollment);
        $filters = $request->only(['period', 'assignment', 'from', 'to']);
        
        $attendances = $this->attendanceService->getStudentHistory($enrollment->id, $filters);
        
        return AttendanceResource::collection($attendances);
    }

    /**
     * GET /api/enrollments/{enrollment}/attendance-stats
     * Estadísticas de asistencia.
     */
    public function studentStats(Enrollment $enrollment, Request $request): JsonResponse
    {
        $this->authorize('view', $enrollment);
        $periodId = $request->query('period_id');
        $stats = $this->attendanceService->getStudentStats($enrollment->id, $periodId);
        
        return response()->json($stats);
    }
}
