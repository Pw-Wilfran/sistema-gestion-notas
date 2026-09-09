<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Institution;
use App\Http\Resources\InstitutionResource;
use App\Http\Requests\StoreInstitutionRequest;
use App\Http\Requests\UpdateInstitutionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;

class InstitutionController extends Controller
{
    /**
     * GET /api/master/institutions
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Institution::class);

        $institutions = Institution::query()
            ->when(request()->user()->institution_id, function ($query) {
                $query->where('id', request()->user()->institution_id);
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;

                $q->where(function ($query) use ($search) {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('official_name', 'like', "%{$search}%")
                        ->orWhere('slogan', 'like', "%{$search}%")
                        ->orWhere('dane_code', 'like', "%{$search}%")
                        ->orWhere('icfes_code', 'like', "%{$search}%")
                        ->orWhere('nit', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('district', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('rector_name', 'like', "%{$search}%");
                });
            })

            ->when($request->filled('department'), fn($q) =>
            $q->where('department', $request->department))

            ->when($request->filled('city'), fn($q) =>
            $q->where('city', $request->city))

            ->when($request->filled('district'), fn($q) =>
            $q->where('district', $request->district))

            ->when($request->filled('is_active'), fn($q) =>
            $q->where(
                'is_active',
                filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)
            ))

            ->orderBy('name')

            ->paginate($request->integer('per_page', 15));

        return InstitutionResource::collection($institutions);
    }

    /**
     * POST /api/master/institutions
     */
    public function store(StoreInstitutionRequest $request): InstitutionResource
    {
        $this->authorize('create', Institution::class);

        $validatedData = $request->validated();

        if ($request->hasFile('logo')) {

            $upload = cloudinary()
                ->uploadApi()
                ->upload(
                    $request->file('logo')->getRealPath(),
                    [
                        'folder' => 'institution'
                    ]
                );

            $validatedData['logo_public_id'] = $upload['public_id'];
            $validatedData['logo_url'] = $upload['secure_url'];
        }

        $institution = Institution::create($validatedData);

        return new InstitutionResource($institution);
    }

    /**
     * GET /api/master/institutions/{institution}
     */
    public function show(Institution $institution): InstitutionResource
    {
        $this->authorize('view', $institution);

        return new InstitutionResource($institution);
    }

    /**
     * PUT /api/master/institutions/{institution}
     */
    public function update(
    UpdateInstitutionRequest $request,
    Institution $institution
    ): InstitutionResource {
        $this->authorize('update', $institution);

        $validatedData = $request->validated();

        if ($request->hasFile('logo')) {

            // Eliminar logo anterior si existe
            if ($institution->logo_public_id) {
                cloudinary()
                    ->uploadApi()
                    ->destroy($institution->logo_public_id);
            }

            $upload = cloudinary()
                ->uploadApi()
                ->upload(
                    $request->file('logo')->getRealPath(),
                    [
                        'folder' => 'institution'
                    ]
                );

            $validatedData['logo_url'] = $upload['secure_url'];
            $validatedData['logo_public_id'] = $upload['public_id'];
            
        }

        $institution->update($validatedData);

        return new InstitutionResource($institution->fresh());
    }

    /**
     * DELETE /api/master/institutions/{institution}
     */
    public function destroy(Institution $institution): JsonResponse
    {
        $this->authorize('delete', $institution);

        if ($institution->academicYears()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una institución con años académicos registrados.'
            ], 422);
        }

        if ($institution->logo_public_id) {
            cloudinary()
                ->uploadApi()
                ->destroy($institution->logo_public_id);
        }

        $institution->delete();

        return response()->json([
            'message' => 'Institución eliminada correctamente.'
        ]);
    }

    /**
     * PATCH /api/master/institutions/{institution}/toggle
     */
    public function toggle(Institution $institution): InstitutionResource
    {
        $this->authorize('toggle', $institution);

        $institution->update(['is_active' => ! $institution->is_active]);

        return new InstitutionResource($institution->fresh());
    }
}
