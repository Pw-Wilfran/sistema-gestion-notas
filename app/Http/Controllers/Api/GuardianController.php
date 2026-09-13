<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\StoreGuardianRequest;
use App\Http\Requests\UpdateGuardianRequest;
use App\Http\Resources\GuardianResource;
use App\Models\Guardian;
use App\Models\User;
use App\Services\GuardianService;

class GuardianController extends Controller
{
    public function __construct(
        protected GuardianService $guardianService
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Guardian::class);

        $guardians = Guardian::query()
            ->with(['user.roles', 'students.user'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('document', 'like', "%{$request->search}%")
                        ->orWhere('relationship', 'like', "%{$request->search}%")
                        ->orWhereHas('user', function ($uq) use ($request) {
                            $uq->where('first_name', 'like', "%{$request->search}%")
                                ->orWhere('last_name', 'like', "%{$request->search}%")
                                ->orWhere('email', 'like', "%{$request->search}%");
                        });
                });
            })
            ->paginate($request->integer('per_page', 10));

        return GuardianResource::collection($guardians);
    }

    public function store(
        StoreGuardianRequest $request
    ): GuardianResource {
        $this->authorize('create', Guardian::class);

        $guardian = $this->guardianService->create(
            $request->validated()
        );

        return new GuardianResource(
            $guardian->load('user.roles')
        );
    }

    public function show(Guardian $guardian): GuardianResource
    {
        $this->authorize('view', $guardian);

        return new GuardianResource(
            $guardian->load(['user.roles', 'students.user'])
        );
    }

    public function update(
        UpdateGuardianRequest $request,
        Guardian $guardian
    ): GuardianResource {
        $this->authorize('update', $guardian);

        $guardian = $this->guardianService->update(
            $guardian,
            $request->validated()
        );

        return new GuardianResource($guardian);
    }

    public function destroy(Guardian $guardian): JsonResponse
    {
        $this->authorize('delete', $guardian);

        $this->guardianService->delete($guardian);

        return response()->json([
            'message' => 'Acudiente eliminado correctamente'
        ]);
    }
}
