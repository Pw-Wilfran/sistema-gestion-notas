<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\PasswordReset;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();
        
        $user = User::with('roles')->where(function($q) use ($credentials) {
            $q->where('email', $credentials['login'])
                ->orWhere('username', $credentials['login']);
        })->first();
        
        // Regla 1: Usuario debe existir
        if (!$user) {
            throw ValidationException::withMessages([
                'login' => ['Credenciales inválidas'],
            ]);
        }
        
        // Regla 2: Contraseña correcta
        if (!Hash::check($credentials['password'], $user->password_hash)) {
            throw ValidationException::withMessages([
                'login' => ['Credenciales inválidas'],
            ]);
        }
        
        // Regla 3: Usuario activo
        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'login' => ['Usuario inactivo'],
            ]);
        }
        
        // Regla 4: Debe tener rol
        if ($user->roles->isEmpty()) {
            throw ValidationException::withMessages([
                'login' => ['Acceso denegado'],
            ]);
        }
        
        // Regla 5: Rol activo
        $activeRoles = $user->roles->where('is_active', true);
        if ($activeRoles->isEmpty()) {
            throw ValidationException::withMessages([
                'login' => ['Acceso denegado'],
            ]);
        }
        
        // Registrar LOGIN en Auditoría
        $this->logAudit('LOGIN', $user, null, null);
        
        return response()->json([
            'message' => 'Login exitoso',
            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'roles' => $activeRoles->pluck('name')->values()->toArray(),
            ],
            'token' => $user->createToken('auth-token')->plainTextToken,
        ]);
    }
    
    public function logout(Request $request)
    {
        $user = $request->user();
        $user->tokens()->delete();
        
        $this->logAudit('LOGOUT', $user, null, null);
        
        return response()->json([
            'message' => 'Logout exitoso',
        ]);
    }
    
    public function me(Request $request)
    {
        $user = $request->user();
        
        return response()->json([
            'id' => $user->id,
            'full_name' => $user->full_name,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'roles' => $user->roles()->where('is_active', true)->pluck('name')->toArray(),
        ]);
    }
    
    public function changePassword(ChangePasswordRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();
        
        if (!Hash::check($data['current_password'], $user->password_hash)) {
            throw ValidationException::withMessages([
                'current_password' => ['Contraseña actual incorrecta'],
            ]);
        }
        
        $oldData = $user->toArray();
        $user->update([
            'password_hash' => Hash::make($data['new_password']),
        ]);
        
        $this->logAudit('CHANGE_PASSWORD', $user, $oldData, $user->toArray());
        
        return response()->json([
            'message' => 'Contraseña actualizada exitosamente',
        ]);
    }
    
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        
        $status = Password::sendResetLink(
            $request->only('email')
        );
        
        return $status === Password::RESET_LINK_SENT
                    ? response()->json(['message' => 'Enlace de recuperación enviado'])
                    : response()->json(['message' => 'Error al enviar el enlace'], 500);
    }
    
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);
        
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $oldData = $user->toArray();
                $user->password_hash = Hash::make($password);
                $user->save();
                $this->logAudit('CHANGE_PASSWORD', $user, $oldData, $user->toArray());
                event(new PasswordReset($user));
            }
        );
        
        return $status === Password::PASSWORD_RESET
                    ? response()->json(['message' => 'Contraseña restablecida exitosamente'])
                    : response()->json(['message' => 'Error al restablecer la contraseña'], 422);
    }
    
    protected function logAudit($action, $user, $oldData, $newData)
    {
        $ip = request()->ip();
        
        // Defer DB insert to run after HTTP response is sent
        app()->terminating(function () use ($action, $user, $oldData, $newData, $ip) {
            DB::table('audits')->insert([
                'user_id' => $user->id,
                'affected_table' => 'users',
                'action' => $action,
                'old_data' => $oldData ? json_encode($oldData) : null,
                'new_data' => $newData ? json_encode($newData) : null,
                'created_at' => now(),
                'ip_address' => $ip,
            ]);
        });
    }
}
