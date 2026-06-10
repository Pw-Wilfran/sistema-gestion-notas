<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Http\Resources\UserResource;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * GET /api/users
     * Filtros: search (nombre, email, username), is_active, role_id
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->with('roles')
            ->when($request->filled('search'), fn ($q) =>
                $q->where(fn ($q2) =>
                    $q2->where('first_name', 'like', "%{$request->search}%")
                        ->orWhere('last_name',  'like', "%{$request->search}%")
                        ->orWhere('email',      'like', "%{$request->search}%")
                        ->orWhere('username',   'like', "%{$request->search}%")))
            ->when($request->filled('is_active'), fn ($q) =>
                $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            ->when($request->filled('role_id'), fn ($q) =>
                $q->whereHas('roles', fn ($q2) =>
                    $q2->where('role_id', $request->role_id)))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate($request->integer('per_page', 15));

        return UserResource::collection($users);
    }

    /**
     * POST /api/users
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        
        // Asignamos el password directamente. 
        // El modelo User tiene un cast 'hashed' para 'password_hash' en Laravel 11.
        $data['password_hash'] = $data['password'];
        
        $user = User::create($data);

        if ($request->has('role_ids')) {
            $user->roles()->sync($request->role_ids);
        }

        return response()->json(new UserResource($user->load('roles')), 201);
    }

    /**
     * GET /api/users/{user}
     */
    public function show(User $user): UserResource
    {
        $user->load(['roles', 'teacher', 'student', 'guardian']);

        return new UserResource($user);
    }

    /**
     * PUT /api/users/{user}
     */
    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $data = $request->validated();

        if (!empty($data['password'])) {
            $data['password_hash'] = Hash::make($data['password']);
        }
        unset($data['password'], $data['password_confirmation']);

        $user->update($data);

        if ($request->has('role_ids')) {
            $user->roles()->sync($request->role_ids);
        }

        return new UserResource($user->fresh()->load('roles'));
    }

    /**
     * DELETE /api/users/{user}
     */
    public function destroy(User $user): JsonResponse
    {
        if ($user->teacher()->exists() || $user->student()->exists() || $user->guardian()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un usuario vinculado a un docente, estudiante o acudiente.',
            ], 422);
        }

        $user->delete();

        return response()->json(['message' => 'Usuario eliminado correctamente.']);
    }

    /**
     * PATCH /api/users/{user}/toggle
     */
    public function toggle(User $user): UserResource
    {
        $user->update(['is_active' => ! $user->is_active]);

        return new UserResource($user->fresh()->load('roles'));
    }

    /**
     * PUT /api/users/{user}/roles
     * Sincroniza roles del usuario (reemplaza los actuales).
     */
    public function syncRoles(
    Request $request,
    User $user
    ): UserResource {

        $request->validate([
            'role_ids'   => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $user->roles()->sync(
            $request->role_ids
        );

        return new UserResource(
            $user->fresh()->load('roles')
        );
    }
}
