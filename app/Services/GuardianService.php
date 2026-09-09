<?php

namespace App\Services;

use App\Models\Guardian;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class GuardianService
{
    public function create(array $data): Guardian
    {
        return DB::transaction(function () use ($data) {

            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'username' => $data['username'],
                'password_hash' => Hash::make($data['password']),
                'is_active' => $data['is_active'] ?? true,
            ]);

            // 2. Asignar rol de acudiente (Búsqueda más flexible)
                $guardianRole = Role::where('name', 'ACUDIENTE')
                    ->orWhere('name', 'Acudiente')
                    ->orWhere('name', 'acudiente')
                    ->first();

                if ($guardianRole) {
                    $user->roles()->attach($guardianRole->id);
                }

            return Guardian::create([
                'user_id' => $user->id,
                'document' => $data['document'],
                'relationship' => $data['relationship'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);
        });
    }

    public function update(Guardian $guardian, array $data): Guardian
    {
        return DB::transaction(function () use ($guardian, $data) {

            $user = $guardian->user;

            $user->first_name = $data['first_name'] ?? $user->first_name;
            $user->last_name  = $data['last_name'] ?? $user->last_name;
            $user->email      = $data['email'] ?? $user->email;
            $user->username   = $data['username'] ?? $user->username;
            $user->is_active  = $data['is_active'] ?? $user->is_active;

            if (!empty($data['password'])) {
                $user->password_hash = Hash::make($data['password']);
            }

            $user->save();

            $guardian->update([
                'document' => array_key_exists('document', $data) ? $data['document'] : $guardian->document,
                'relationship' => array_key_exists('relationship', $data) ? $data['relationship'] : $guardian->relationship,
                'phone' => array_key_exists('phone', $data) ? $data['phone'] : $guardian->phone,
                'address' => array_key_exists('address', $data) ? $data['address'] : $guardian->address,
                'is_active' => array_key_exists('is_active', $data) ? $data['is_active'] : $guardian->is_active,
            ]);

            return $guardian->load('user.roles');
        });
    }

    public function delete(Guardian $guardian): void
    {
        DB::transaction(function () use ($guardian) {

            if ($guardian->students()->exists()) {
                abort(response()->json([
                    'message' => 'No se puede eliminar un acudiente con estudiantes asociados.',
                    'errors' => [
                        'guardian' => [
                            'No se puede eliminar un acudiente con estudiantes asociados.'
                        ]
                    ]
                ], 422));
            }

            if ($guardian->user) {
                $guardian->user->roles()->detach();
                $guardian->user()->delete();
            }

            $guardian->delete();
        });
    }
}