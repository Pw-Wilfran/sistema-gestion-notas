<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicEventRequest;
use App\Http\Requests\UpdateAcademicEventRequest;
use App\Http\Resources\AcademicEventResource;
use App\Models\AcademicEvent;
use App\Models\AcademicYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AcademicEventController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    //  GET /academic-years/{academic_year}/events
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Lista los eventos de un año académico.
     * Devuelve academic_year + data[] con permissions por item.
     */
    public function index(AcademicYear $academicYear): JsonResponse
    {
        $events = AcademicEvent::where('academic_year_id', $academicYear->id)
            ->orderBy('start_date')
            ->get();

        $data = $events->map(fn(AcademicEvent $event) =>
            (new AcademicEventResource($event))->toArray(request())
        );

        return response()->json([
            'academic_year' => [
                'id'     => $academicYear->id,
                'year'   => $academicYear->year,
                'status' => $academicYear->status,
            ],
            'data' => $data,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  POST /academic-years/{academic_year}/events
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Crea un evento dentro del año académico indicado en la ruta.
     */
    public function store(StoreAcademicEventRequest $request, AcademicYear $academicYear): JsonResponse
    {
        // Validación de negocio: no crear eventos en un año CLOSED
        if ($academicYear->status === 'CLOSED') {
            return response()->json([
                'message' => 'No se pueden crear eventos en un año académico cerrado.',
            ], 422);
        }

        $event = AcademicEvent::create([
            ...$request->validated(),
            'academic_year_id' => $academicYear->id,
            'created_by'       => Auth::id(),
            'is_active'        => true,
        ]);

        return response()->json(
            (new AcademicEventResource($event))->withDescription()->toArray(request()),
            201
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  GET /events/{event}
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Detalle de un evento. Incluye description y permissions.
     */
    public function show(AcademicEvent $academicEvent): JsonResponse
    {
        return response()->json(
            (new AcademicEventResource($academicEvent))->withDescription()->toArray(request())
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PUT /events/{event}
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Actualiza un evento, solo si todavía está activo (is_active = true).
     */
    public function update(UpdateAcademicEventRequest $request, AcademicEvent $academicEvent): JsonResponse
    {
        if (!$academicEvent->is_active) {
            return response()->json([
                'message' => 'No se puede editar un evento que ya ha finalizado.',
            ], 422);
        }

        $academicEvent->update($request->validated());

        return response()->json(
            (new AcademicEventResource($academicEvent->fresh()))->withDescription()->toArray(request())
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  DELETE /events/{event}
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Elimina un evento, solo si su fecha de inicio aún no ha pasado.
     */
    public function destroy(AcademicEvent $academicEvent): JsonResponse
    {
        $today = now()->toDateString();

        if ($academicEvent->start_date && $academicEvent->start_date->toDateString() < $today) {
            return response()->json([
                'message' => 'No se puede eliminar un evento cuya fecha ya pasó.',
            ], 422);
        }

        $academicEvent->delete();

        return response()->json([
            'message' => 'Evento eliminado correctamente.',
        ]);
    }
}