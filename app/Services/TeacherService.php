<?php

namespace App\Services;

use App\Models\User;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use App\Models\Role;

class TeacherService
{
    /**
     * Crear docente + usuario
     */
    public function create(array $data): Teacher
    {
        try {
            return DB::transaction(function () use ($data) {
                // 1. Crear el usuario base
                $user = User::create([
                    'first_name'    => $data['first_name'],
                    'last_name'     => $data['last_name'],
                    'email'         => $data['email'],
                    'username'      => $data['username'],
                    'password_hash' => $data['password'], // El cast 'hashed' en User.php se encarga del hash
                    'is_active'     => $data['is_active'] ?? true,
                ]);

                // 2. Asignar rol de DOCENTE (Búsqueda más flexible)
                $teacherRole = Role::where('name', 'DOCENTE')
                    ->orWhere('name', 'Docente')
                    ->orWhere('name', 'docente')
                    ->first();

                if ($teacherRole) {
                    $user->roles()->attach($teacherRole->id);
                }

                // 3. Crear el registro de docente vinculado al usuario
                return $user->teacher()->create([
                    'document'   => $data['document'],
                    'phone'      => $data['phone'] ?? null,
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
    public function update(Teacher $teacher, array $data): Teacher
    {
        try {
            DB::transaction(function () use ($teacher, $data) {
                // 1. Actualizar datos del usuario vinculado
                $userData = [
                    'first_name' => $data['first_name'],
                    'last_name'  => $data['last_name'],
                    'email'      => $data['email'],
                    'username'   => $data['username'],
                ];

                if (! empty($data['password'])) {
                    $userData['password_hash'] = $data['password']; // Cast 'hashed' en User.php
                }

                $teacher->user()->update($userData);

                // 2. Actualizar datos del docente
                $teacher->update([
                    'document'   => $data['document'],
                    'phone'      => $data['phone'] ?? null,
                    'is_active'  => $data['is_active'] ?? $teacher->is_active,
                ]);
            });

            return $teacher->fresh()->load('user');
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Sincronizar acudientes
     */
    

    public function toggle(Teacher $teacher): Teacher
    {
        DB::transaction(function () use ($teacher) {    

            $newState = ! $teacher->is_active;

            $teacher->update([
                'is_active' => $newState
            ]);

            $teacher->user->update([
                'is_active' => $newState
            ]);
        });

        return $teacher->fresh()->load('user');
    }
}