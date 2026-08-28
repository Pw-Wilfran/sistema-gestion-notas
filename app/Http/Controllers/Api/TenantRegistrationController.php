<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Models\User;
use App\Models\Role;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TenantRegistrationController extends Controller
{
    /**
     * Registra una nueva institución y su usuario administrador.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            // Datos del Usuario
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'username' => 'required|string|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            
            // Datos de la Institución
            'institution_name' => 'required|string|max:255',
            'institution_email' => 'nullable|string|email|max:255',
            'institution_phone' => 'nullable|string|max:50',
        ]);

        try {
            DB::beginTransaction();

            // 1. Crear la Institución
            $institution = Institution::create([
                'name' => $validated['institution_name'],
                'official_name' => $validated['institution_name'],
                'email' => $validated['institution_email'],
                'phone' => $validated['institution_phone'],
                'is_active' => true,
            ]);

            // 2. Crear el Usuario Administrador y asignarlo a la Institución
            // Deshabilitamos los eventos de modelo temporalmente para evitar 
            // que BelongsToInstitution inyecte un institution_id erróneo
            $user = User::withoutEvents(function () use ($validated, $institution) {
                return User::create([
                    'institution_id' => $institution->id,
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'email' => $validated['email'],
                    'username' => $validated['username'],
                    'password_hash' => Hash::make($validated['password']),
                    'is_active' => true,
                ]);
            });

            // 3. Asignar el rol ADMINISTRADOR
            $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
            if (!$adminRole) {
                throw new \Exception("El rol ADMINISTRADOR no existe en el sistema.");
            }
            $user->roles()->attach($adminRole->id);

            // 4. Configurar datos académicos base
            $this->setupBaseAcademicData($institution->id);

            DB::commit();

            // 5. Retornar respuesta y token
            return response()->json([
                'message' => 'Institución y usuario registrados exitosamente',
                'user' => [
                    'id' => $user->id,
                    'full_name' => $user->full_name,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'email' => $user->email,
                    'roles' => ['ADMINISTRADOR'],
                ],
                'token' => $user->createToken('auth-token')->plainTextToken,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            throw ValidationException::withMessages([
                'general' => ['Ocurrió un error al registrar la institución: ' . $e->getMessage()],
            ]);
        }
    }

    /**
     * Configura el sistema de notas, año y periodos base para la nueva institución.
     */
    private function setupBaseAcademicData($institutionId)
    {
        // Sistema de calificación estándar
        $gradingSystem = GradingSystem::create([
            'institution_id' => $institutionId,
            'name' => 'Escala 0-5',
            'type' => 'QUANTITATIVE',
            'min_value' => 0,
            'max_value' => 5,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        // Escalas
        $scales = [
            ['name' => 'Superior', 'min' => 4.6, 'max' => 5.0, 'passing' => true],
            ['name' => 'Alto', 'min' => 4.0, 'max' => 4.5, 'passing' => true],
            ['name' => 'Básico', 'min' => 3.0, 'max' => 3.9, 'passing' => true],
            ['name' => 'Bajo', 'min' => 0.0, 'max' => 2.9, 'passing' => false],
        ];

        foreach ($scales as $scale) {
            GradingScale::create([
                'institution_id' => $institutionId,
                'grading_system_id' => $gradingSystem->id,
                'name' => $scale['name'],
                'min_score' => $scale['min'],
                'max_score' => $scale['max'],
                'is_passing' => $scale['passing'],
            ]);
        }

        // Año Académico Actual
        $currentYear = date('Y');
        $academicYear = AcademicYear::create([
            'institution_id' => $institutionId,
            'grading_system_id' => $gradingSystem->id,
            'year' => $currentYear,
            'start_date' => "$currentYear-01-01",
            'end_date' => "$currentYear-12-31",
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);

        // 4 Periodos base
        $periods = [
            ['number' => 1, 'name' => 'Primer Periodo', 'start' => "$currentYear-01-01", 'end' => "$currentYear-03-31"],
            ['number' => 2, 'name' => 'Segundo Periodo', 'start' => "$currentYear-04-01", 'end' => "$currentYear-06-30"],
            ['number' => 3, 'name' => 'Tercer Periodo', 'start' => "$currentYear-07-01", 'end' => "$currentYear-09-30"],
            ['number' => 4, 'name' => 'Cuarto Periodo', 'start' => "$currentYear-10-01", 'end' => "$currentYear-12-31"],
        ];

        foreach ($periods as $period) {
            Period::create([
                'institution_id' => $institutionId,
                'academic_year_id' => $academicYear->id,
                'number' => $period['number'],
                'name' => $period['name'],
                'percentage' => 25,
                'start_date' => $period['start'],
                'end_date' => $period['end'],
                'status' => 'ACTIVE',
            ]);
        }

        // Configuración del sistema
        SystemSetting::create([
            'institution_id' => $institutionId,
            'key' => 'current_academic_year_id',
            'value' => $academicYear->id,
        ]);
    }
}
