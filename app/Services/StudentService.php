<?php

namespace App\Services;

use App\Models\User;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\Role;

use App\Models\Guardian;

class StudentService
{
    /**
     * Crear estudiante + usuario
     */
    public function create(array $data): Student
    {
        try {
            return DB::transaction(function () use ($data) {
                // 1. Crear el usuario base
                $user = User::create([
                    'first_name'    => $data['first_name'],
                    'last_name'     => $data['last_name'],
                    'email'         => $data['email'] ?? null,
                    'username'      => $data['username'],
                    'password_hash' => Hash::make($data['password'] ?? Str::random(20)),
                    'is_active'     => $data['is_active'] ?? true,
                ]);

                // 2. Asignar rol de ESTUDIANTE (Búsqueda más flexible)
                $studentRole = Role::where('name', 'ESTUDIANTE')
                    ->orWhere('name', 'Student')
                    ->orWhere('name', 'student')
                    ->first();

                if ($studentRole) {
                    $user->roles()->attach($studentRole->id);
                }

                // 3. Crear el registro de estudiante vinculado al usuario
                return $user->student()->create([
                    'document'   => $data['document'],
                    'birth_date' => $data['birth_date'] ?? null,
                    'phone'      => $data['phone'] ?? null,
                    'address'    => $data['address'] ?? null,
                    'is_active'  => $data['is_active'] ?? true,
                ]);
            });
        } catch (\Exception $e) {
            // Log the error or rethrow to be caught by the global exception handler
            throw $e;
        }
    }

    /**
     * Actualizar estudiante + usuario
     */
    public function update(Student $student, array $data): Student
    {
        try {
            DB::transaction(function () use ($student, $data) {
                // 1. Actualizar datos del usuario vinculado (usando instancia del modelo)
                $user = $student->user;

                $user->first_name = $data['first_name'] ?? $user->first_name;
                $user->last_name  = $data['last_name'] ?? $user->last_name;
                $user->email      = array_key_exists('email', $data) ? $data['email'] : $user->email;
                $user->username   = $data['username'] ?? $user->username;

                if (array_key_exists('is_active', $data)) {
                    $user->is_active = (bool) $data['is_active'];
                }

                if (! empty($data['password'])) {
                    $user->password_hash = Hash::make($data['password']);
                }

                $user->save();

                // 2. Actualizar datos del estudiante
                $student->update([
                    'document'   => array_key_exists('document', $data) ? $data['document'] : $student->document,
                    'birth_date' => array_key_exists('birth_date', $data) ? $data['birth_date'] : $student->birth_date,
                    'phone'      => array_key_exists('phone', $data) ? $data['phone'] : $student->phone,
                    'address'    => array_key_exists('address', $data) ? $data['address'] : $student->address,
                    'is_active'  => array_key_exists('is_active', $data) ? $data['is_active'] : $student->is_active,
                ]);
            });

            return $student->fresh()->load('user');
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Sincronizar acudientes
     */
    public function syncGuardians(Student $student, array $guardians): Student
    {
        $primaryCount = collect($guardians)
            ->where('is_primary', true)
            ->count();

        if ($primaryCount > 1) {
            abort(response()->json([
                'message' => 'Solo puede haber un acudiente principal.',
                'errors' => [
                    'guardians' => [
                        'Solo un acudiente puede ser el principal.'
                    ]
                ]
            ], 422));
        }

        $guardianIds = collect($guardians)->pluck('id')->filter()->all();
        if (!empty($guardianIds)) {
            $validCount = Guardian::withoutGlobalScopes()
                ->whereIn('id', $guardianIds)
                ->where('institution_id', $student->institution_id)
                ->count();

            if ($validCount !== count($guardianIds)) {
                abort(response()->json([
                    'message' => 'Uno o más acudientes no pertenecen a la institución del estudiante.',
                    'errors' => [
                        'guardians' => [
                            'Uno o más acudientes no pertenecen a la institución del estudiante.'
                        ]
                    ]
                ], 422));
            }
        }

        $syncData = collect($guardians)
            ->mapWithKeys(fn ($guardian) => [
                $guardian['id'] => [
                    'is_primary' => $guardian['is_primary'] ?? false,
                    'is_active'  => true,
                ]
            ])
            ->toArray();

        $student->guardians()->sync($syncData);

        return $student->fresh()->load([
            'user',
            'guardians.user'
        ]);
    }

    public function toggle(Student $student): Student
    {
        DB::transaction(function () use ($student) {

            $newState = ! $student->is_active;

            $student->update([
                'is_active' => $newState
            ]);

            $student->user->update([
                'is_active' => $newState
            ]);
        });

        return $student->fresh()->load('user');
    }
}