<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicEventRequest;
use App\Http\Requests\UpdateAcademicEventRequest;
use App\Http\Resources\AcademicEventResource;
use App\Models\AcademicEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

class AcademicEventController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $events = AcademicEvent::with(['academicYear', 'creator'])
            ->latest()
            ->paginate(20);

        return AcademicEventResource::collection($events);
    }

    public function store(StoreAcademicEventRequest $request): AcademicEventResource|JsonResponse
    {
        $data = $request->validated();
        
        // Asignar automáticamente el usuario autenticado si no se envía uno
        if (empty($data['created_by'])) {
            if (Auth::check()) {
                $data['created_by'] = Auth::id();
            } else {
                return response()->json([
                    'message' => 'El campo created_by es obligatorio cuando no hay una sesión activa.'
                ], 422);
            }
        }

        $event = AcademicEvent::create($data);

        return new AcademicEventResource($event->load(['academicYear', 'creator']));
    }

    public function show(AcademicEvent $academicEvent): AcademicEventResource
    {
        return new AcademicEventResource($academicEvent->load(['academicYear', 'creator']));
    }

    public function update(UpdateAcademicEventRequest $request, AcademicEvent $academicEvent): AcademicEventResource
    {
        $academicEvent->update($request->validated());

        return new AcademicEventResource($academicEvent->load(['academicYear', 'creator']));
    }

    public function destroy(AcademicEvent $academicEvent): JsonResponse
    {
        $academicEvent->delete();

        return response()->json(['message' => 'Academic event deleted successfully.'], 200);
    }
}