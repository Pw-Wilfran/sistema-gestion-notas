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
        $enrollments = $assignment->getEnrollments();
        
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
     * POST o PUT /api/attendances/bulk
     * Registra o actualiza masivamente la asistencia.
     */
    public function storeBulk(BulkAttendanceRequest $request): JsonResponse
    {
        $assignment = AcademicAssignment::findOrFail($request->assignment_id);
        Gate::authorize('createBulk', [Attendance::class, $assignment]);

        try {
            $this->attendanceService->storeBulk($request->validated());

            return response()->json([
                'message' => 'Asistencia registrada correctamente.'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/enrollments/{enrollment}/attendances
     * Historial de asistencia de un estudiante.
     */
    public function studentHistory(Enrollment $enrollment, Request $request)
    {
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
        $periodId = $request->query('period_id');
        $stats = $this->attendanceService->getStudentStats($enrollment->id, $periodId);
        
        return response()->json($stats);
    }
}
