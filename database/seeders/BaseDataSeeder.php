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
        // 1. Crear Institución con datos oficiales completos para certificados y boletines
        $institution = Institution::updateOrCreate(
            ['dane_code' => '419698002329'],
            [
                'name' => 'Institución Educativa Chayuce Yat Juan Tama',
                'official_name' => 'Institución Educativa Chayuce Yat Juan Tama',
                'resolution' => '01108 de Febrero 17 de 2010',
                'department' => 'Cauca',
                'city' => 'Santander de Quilichao',
                'district' => 'Resguardo Indígena de Canoas',
                'address' => 'Santander de Quilichao, Resguardo Indígena de Canoas, Vereda las vueltas',
                'nit' => '800.197.871-6',
                'icfes_code' => '123456',
                'rector_name' => 'Esp. Juan Carlos Tama',
                'phone' => '3101234567',
                'email' => 'contacto@colegiodemo.edu.co',
                'is_active' => true,
            ]
        );

        // 2. Roles (delegado a RoleSeeder que se ejecuta antes en DatabaseSeeder)

        // 3. Crear Usuario Admin
        $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'institution_id' => $institution->id,
                'first_name' => 'Administrador',
                'last_name' => 'Sistema',
                'email' => 'admin@demo.co',
                'password_hash' => Hash::make('admin123'),
                'is_active' => true,
            ]
        );
        if ($adminRole) {
            $admin->roles()->syncWithoutDetaching([$adminRole->id]);
        }

        // 4. Crear Sistema de Calificación (Escala 1 a 5 según MEN)
        $gradingSystem = GradingSystem::updateOrCreate(
            ['name' => 'Escala Nacional 1-5', 'institution_id' => $institution->id],
            [
                'type' => 'QUANTITATIVE',
                'min_value' => 1.0,
                'max_value' => 5.0,
                'passing_score' => 3.0,
                'decimal_places' => 1,
                'is_active' => true,
            ]
        );

        // 5. Crear Niveles de Desempeño (Scales según MEN: Superior, Alto, Básico, Bajo)
        GradingScale::updateOrCreate(
            ['grading_system_id' => $gradingSystem->id, 'name' => 'Superior', 'institution_id' => $institution->id],
            [
                'abbreviation' => 'SUP',
                'min_score' => 4.6,
                'max_score' => 5.0,
                'numeric_equivalent' => 5.0,
                'is_passing' => true,
            ]
        );
        GradingScale::updateOrCreate(
            ['grading_system_id' => $gradingSystem->id, 'name' => 'Alto', 'institution_id' => $institution->id],
            [
                'abbreviation' => 'ALT',
                'min_score' => 4.0,
                'max_score' => 4.5,
                'numeric_equivalent' => 4.0,
                'is_passing' => true,
            ]
        );
        GradingScale::updateOrCreate(
            ['grading_system_id' => $gradingSystem->id, 'name' => 'Básico', 'institution_id' => $institution->id],
            [
                'abbreviation' => 'BAS',
                'min_score' => 3.0,
                'max_score' => 3.9,
                'numeric_equivalent' => 3.0,
                'is_passing' => true,
            ]
        );
        GradingScale::updateOrCreate(
            ['grading_system_id' => $gradingSystem->id, 'name' => 'Bajo', 'institution_id' => $institution->id],
            [
                'abbreviation' => 'BAJ',
                'min_score' => 1.0,
                'max_score' => 2.9,
                'numeric_equivalent' => 1.0,
                'is_passing' => false,
            ]
        );

        // 6. Crear Año Académico y 4 Periodos
        $currentYear = (int) date('Y');
        $academicYear = AcademicYear::updateOrCreate(
            ['year' => $currentYear, 'institution_id' => $institution->id],
            [
                'status' => 'ACTIVE',
                'start_date' => "{$currentYear}-01-15",
                'end_date' => "{$currentYear}-11-30",
                'grading_system_id' => $gradingSystem->id,
                'is_active' => true,
            ]
        );

        Period::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'number' => 1, 'institution_id' => $institution->id],
            [
                'name' => 'Primer Periodo',
                'percentage' => 25.0,
                'start_date' => "{$currentYear}-01-15",
                'end_date' => "{$currentYear}-03-31",
                'status' => 'ACTIVE',
                'is_active' => true,
            ]
        );
        Period::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'number' => 2, 'institution_id' => $institution->id],
            [
                'name' => 'Segundo Periodo',
                'percentage' => 25.0,
                'start_date' => "{$currentYear}-04-01",
                'end_date' => "{$currentYear}-06-15",
                'status' => 'ACTIVE',
                'is_active' => true,
            ]
        );
        Period::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'number' => 3, 'institution_id' => $institution->id],
            [
                'name' => 'Tercer Periodo',
                'percentage' => 25.0,
                'start_date' => "{$currentYear}-06-16",
                'end_date' => "{$currentYear}-09-15",
                'status' => 'ACTIVE',
                'is_active' => true,
            ]
        );
        Period::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'number' => 4, 'institution_id' => $institution->id],
            [
                'name' => 'Cuarto Periodo',
                'percentage' => 25.0,
                'start_date' => "{$currentYear}-09-16",
                'end_date' => "{$currentYear}-11-30",
                'status' => 'ACTIVE',
                'is_active' => true,
            ]
        );

        // 7. Configuraciones del Sistema
        SystemSetting::updateOrCreate(
            ['key' => 'current_academic_year_id', 'institution_id' => $institution->id],
            ['value' => $academicYear->id]
        );
        SystemSetting::updateOrCreate(
            ['key' => 'max_failed_subjects_for_promotion', 'institution_id' => $institution->id],
            ['value' => '2']
        );
    }
}
