<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePeriodRequest;
use App\Http\Requests\UpdatePeriodRequest;
use App\Http\Resources\PeriodResource;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Services\PeriodService;
use Illuminate\Http\JsonResponse;

class PeriodController extends Controller
{
    public function __construct(private readonly PeriodService $service) {}

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /academic-years/{academic_year}/periods
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Lista todos los períodos de un año académico.
     * Devuelve: academic_year + summary + data[] con permissions por item.
     */
    public function index(AcademicYear $academicYear): JsonResponse
    {
        $periods = Period::where('academic_year_id', $academicYear->id)
            ->withCount('activities')   // evita N+1 en can_delete
            ->orderBy('number')
            ->get();

        // Summary calculado en backend (Angular no lo calcula)
        $activePeriod = $periods->firstWhere('status', 'ACTIVE');
        $summary = [
            'total_periods'    => $periods->count(),
            'active_period'    => $activePeriod?->id,
            'total_percentage' => (float) $periods->sum('percentage'),
        ];

        $data = $periods->map(function (Period $period) {
            // activities_count viene del withCount — sin query adicional por período
            return (new PeriodResource($period))
                ->withHasActivities($period->activities_count > 0)
                ->toArray(request());
        });

        return response()->json([
            'academic_year' => [
                'id'     => $academicYear->id,
                'year'   => $academicYear->year,
                'status' => $academicYear->status,
            ],
            'summary' => $summary,
            'data'    => $data,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /academic-years/{academic_year}/periods
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Crea un nuevo período dentro del año académico indicado.
     */
    public function store(StorePeriodRequest $request, AcademicYear $academicYear): JsonResponse
    {
        $period = $this->service->store($academicYear, $request->validated());

        return response()->json(
            (new PeriodResource($period))->toArray(request()),
            201
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /periods/{period}
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Detalle de un período: incluye statistics + permissions.
     */
    public function show(Period $period): JsonResponse
    {
        $resource = (new PeriodResource($period))->withStatistics();

        return response()->json($resource->toArray(request()));
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PUT /periods/{period}
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Actualiza un período. Las restricciones por estado las maneja PeriodService.
     */
    public function update(UpdatePeriodRequest $request, Period $period): JsonResponse
    {
        $period = $this->service->update($period, $request->validated());

        return response()->json(
            (new PeriodResource($period))->toArray(request())
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  DELETE /periods/{period}
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Elimina un período (solo si está INACTIVE y sin actividades).
     */
    public function destroy(Period $period): JsonResponse
    {
        $this->service->destroy($period);

        return response()->json([
            'message' => 'Período eliminado correctamente.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /periods/{period}/activate
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Activa un período. Valida orden, estado del año y que no haya otro activo.
     */
    public function activate(Period $period): JsonResponse
    {
        $result = $this->service->activate($period);

        return response()->json([
            'message'         => 'Período activado correctamente.',
            'current_period'  => $result['current_period'],
            'previous_period' => $result['previous_period'],
        ]);
    }
}