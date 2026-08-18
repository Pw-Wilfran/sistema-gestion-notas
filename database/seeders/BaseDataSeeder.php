<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\Role;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BaseDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Crear Institución
        Institution::create([
            'name' => 'Institución Educativa Chayuce Yat Juan Tama',
            'official_name' => 'Institución Educativa Chayuce Yat Juan Tama',
            'dane_code' => '419698002329',
            'resolution' => '01108 de Febrero 17 de 2010',
            'address' => 'Santander de Quilichao, Resguardo Indígena de Canoas, Vereda las vueltas',
            'nit' => '800.197.871-6',
            'phone' => '3101234567',
            'email' => 'contacto@colegiodemo.edu.co',
        ]);

        // 2. Crear Roles
        Role::create(['name' => 'ADMINISTRADOR']);
        Role::create(['name' => 'DOCENTE']);
        Role::create(['name' => 'ESTUDIANTE']);
        Role::create(['name' => 'ACUDIENTE']);

        // 3. Crear Usuario Admin
        $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
        $admin = User::create([
            'first_name' => 'Admin',
            'last_name' => 'Demo',
            'email' => 'admin@demo.co',
            'username' => 'admin',
            'password_hash' => Hash::make('password'),
            'is_active' => true,
        ]);
        $admin->roles()->attach($adminRole->id);

        // 4. Crear Sistema de Calificación
        $gradingSystem = GradingSystem::create([
            'name' => 'Escala 0-5',
            'type' => 'QUANTITATIVE',
            'min_value' => 0,
            'max_value' => 5,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        // 5. Crear Niveles de Desempeño (Scales
        GradingScale::create([
            'grading_system_id' => $gradingSystem->id,
            'name' => 'Superior',
            'min_score' => 4.6,
            'max_score' => 5.0,
            'is_passing' => true,
        ]);
        GradingScale::create([
            'grading_system_id' => $gradingSystem->id,
            'name' => 'Alto',
            'min_score' => 4.0,
            'max_score' => 4.5,
            'is_passing' => true,
        ]);
        GradingScale::create([
            'grading_system_id' => $gradingSystem->id,
            'name' => 'Básico',
            'min_score' => 3.0,
            'max_score' => 3.9,
            'is_passing' => true,
        ]);
        GradingScale::create([
            'grading_system_id' => $gradingSystem->id,
            'name' => 'Bajo',
            'min_score' => 0,
            'max_score' => 2.9,
            'is_passing' => false,
        ]);

        // 6. Crear Año Académico y Periodos
        $institution = Institution::first();
        $academicYear = AcademicYear::create([
            'year' => date('Y'),
            'status' => 'ACTIVE',
            'start_date' => date('Y-01-01'),
            'end_date' => date('Y-12-31'),
            'grading_system_id' => $gradingSystem->id,
            'institution_id' => $institution->id,
            'is_active' => true,
        ]);

        Period::create([
            'academic_year_id' => $academicYear->id,
            'name' => 'Primer Periodo',
            'number' => 1,
            'percentage' => 25,
            'start_date' => date('Y-01-01'),
            'end_date' => date('Y-03-31'),
            'status' => 'ACTIVE',
        ]);
        Period::create([
            'academic_year_id' => $academicYear->id,
            'name' => 'Segundo Periodo',
            'number' => 2,
            'percentage' => 25,
            'start_date' => date('Y-04-01'),
            'end_date' => date('Y-06-30'),
            'status' => 'ACTIVE',
        ]);
        Period::create([
            'academic_year_id' => $academicYear->id,
            'name' => 'Tercer Periodo',
            'number' => 3,
            'percentage' => 25,
            'start_date' => date('Y-07-01'),
            'end_date' => date('Y-09-30'),
            'status' => 'ACTIVE',
        ]);
        Period::create([
            'academic_year_id' => $academicYear->id,
            'name' => 'Cuarto Periodo',
            'number' => 4,
            'percentage' => 25,
            'start_date' => date('Y-10-01'),
            'end_date' => date('Y-12-31'),
            'status' => 'ACTIVE',
        ]);

        // 7. Configuraciones del Sistema
        SystemSetting::create([
            'key' => 'current_academic_year_id',
            'value' => $academicYear->id,
        ]);
    }
}
