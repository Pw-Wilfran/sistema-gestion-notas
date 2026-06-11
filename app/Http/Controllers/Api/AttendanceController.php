<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkAttendanceRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttendanceController extends Controller
{
    protected AttendanceService $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * GET /api/assignments/{assignment}/attendances
     */
    public function index(int $assignmentId, \Illuminate\Http\Request $request): AnonymousResourceCollection
    {
        $periodId = $request->query('period_id');
        $attendances = $this->attendanceService->getReportByAssignment($assignmentId, $periodId);
        
        return AttendanceResource::collection($attendances);
    }

    /**
     * POST /api/attendances/bulk
     */
    public function store(BulkAttendanceRequest $request): JsonResponse
    {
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
     * GET /api/attendances/{attendance}
     */
    public function show(Attendance $attendance): AttendanceResource
    {
        return new AttendanceResource($attendance->load(['enrollment.student.user', 'assignment', 'period']));
    }

    /**
     * GET /api/enrollments/{enrollment}/attendance-stats
     */
    public function studentStats(int $enrollmentId, \Illuminate\Http\Request $request): JsonResponse
    {
        $periodId = $request->query('period_id');
        $stats = $this->attendanceService->getStudentStats($enrollmentId, $periodId);
        
        return response()->json($stats);
    }

    /**
     * PUT /api/attendances/{attendance}
     */
    public function update(UpdateAttendanceRequest $request, Attendance $attendance): JsonResponse
    {
        try {
            $updated = $this->attendanceService->update($attendance, $request->validated());
            return response()->json(new AttendanceResource($updated));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * DELETE /api/attendances/{attendance}
     */
    public function destroy(Attendance $attendance): JsonResponse
    {
        try {
            $this->attendanceService->delete($attendance);
            return response()->json(['message' => 'Registro de asistencia eliminado correctamente.']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
