<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Flujo completo paso a paso:
     * 1. Roles y datos base institucionales (Admin, Escalas, Periodos, Configuración)
     * 2. Estructura académica (9 áreas, 6 cursos, exactamente 15 materias, 12 secciones)
     * 3. Docentes y directores de grupo
     * 4. Asignaciones académicas (docentes vinculados a las 15 materias por sección)
     * 5. Estudiantes y acudientes vinculados
     * 6. Matrículas activas e inscripción en las 15 materias
     * 7. Actividades académicas (100% por período) y calificaciones realistas
     * 8. Asistencia y observaciones de boletín
     * 9. Simulación académica: Cierre de periodos, resultados finales, boletines y certificados oficiales de 15 materias
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            BaseDataSeeder::class,
        ]);

        // Autenticar al admin para que los siguientes seeders obtengan el institution_id del trait BelongsToInstitution
        $admin = \App\Models\User::where('username', 'admin')->first();
        if ($admin) {
            \Illuminate\Support\Facades\Auth::login($admin);
        }

        $this->call([
            AcademicStructureSeeder::class,
            TeacherSeeder::class,
            AcademicAssignmentSeeder::class,
            StudentSeeder::class,
            GuardianSeeder::class,
            StudentGuardianSeeder::class,
            EnrollmentSeeder::class,
            EnrollmentSubjectSeeder::class,
            ActivitySeeder::class,
            GradeSeeder::class,
            AttendanceSeeder::class,
            ReportObservationSeeder::class,
            AcademicSimulationSeeder::class,
        ]);
    }
}
