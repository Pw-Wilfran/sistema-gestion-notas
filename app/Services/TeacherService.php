<?php

namespace App\Services;

use App\Models\User;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
                    'password_hash' => Hash::make($data['password']),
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
                // 1. Actualizar datos del usuario vinculado (usando instancia del modelo)
                $user = $teacher->user;

                $user->first_name = $data['first_name'] ?? $user->first_name;
                $user->last_name  = $data['last_name'] ?? $user->last_name;
                $user->email      = $data['email'] ?? $user->email;
                $user->username   = $data['username'] ?? $user->username;

                if (array_key_exists('is_active', $data)) {
                    $user->is_active = (bool) $data['is_active'];
                }

                if (! empty($data['password'])) {
                    $user->password_hash = Hash::make($data['password']);
                }

                $user->save();

                // 2. Actualizar datos del docente
                $teacher->update([
                    'document'   => array_key_exists('document', $data) ? $data['document'] : $teacher->document,
                    'phone'      => array_key_exists('phone', $data) ? $data['phone'] : $teacher->phone,
                    'is_active'  => array_key_exists('is_active', $data) ? $data['is_active'] : $teacher->is_active,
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