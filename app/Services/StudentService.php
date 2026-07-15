<?php

namespace App\Services;

use App\Models\User;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Role;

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
                    'password_hash' => $data['password'] ?? Str::random(20), // El cast 'hashed' en User.php se encarga del hash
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
                // 1. Actualizar datos del usuario vinculado
                $userData = [
                    'first_name' => $data['first_name'] ?? $student->user->first_name,
                    'last_name'  => $data['last_name'] ?? $student->user->last_name,
                    'email'      => array_key_exists('email', $data) ? $data['email'] : $student->user->email,
                    'username'   => $data['username'] ?? $student->user->username,
                ];

                if (! empty($data['password'])) {
                    $userData['password_hash'] = $data['password']; // Cast 'hashed' en User.php
                }

                $student->user()->update($userData);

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