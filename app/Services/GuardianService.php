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
                'password_hash' => $data['password'], 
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

            $guardian->user->update([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'username' => $data['username'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            if (!empty($data['password'])) {
                $guardian->user->update([
                    'password_hash' => $data['password'], 
                ]);
            }

            $guardian->update([
                'document' => $data['document'],
                'relationship' => $data['relationship'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            return $guardian->load('user.roles');
        });
    }

    public function delete(Guardian $guardian): void
    {
        DB::transaction(function () use ($guardian) {

            $guardian->user->roles()->detach();

            $guardian->user()->delete();

            $guardian->delete();
        });
    }
}