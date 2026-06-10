<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\Institution;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Course;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Guardian;
use App\Models\StudentGuardian;
use App\Models\Enrollment;
use App\Models\AcademicAssignment;
use App\Models\Activity;
use App\Models\Grade;
use App\Models\ReportObservation;
use Illuminate\Support\Facades\Hash;

class QuickStartSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        $adminRole = Role::firstOrCreate(
            ['name' => 'Admin'],
            ['description' => 'Administrador del sistema', 'is_active' => true]
        );
        $teacherRole = Role::firstOrCreate(
            ['name' => 'Docente'],
            ['description' => 'Personal docente', 'is_active' => true]
        );
        $studentRole = Role::firstOrCreate(
            ['name' => 'Estudiante'],
            ['description' => 'Estudiante matriculado', 'is_active' => true]
        );
        $guardianRole = Role::firstOrCreate(
            ['name' => 'Acudiente'],
            ['description' => 'Acudiente o familiar responsable', 'is_active' => true]
        );

        // 2. Usuario Administrador
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@prueba.com'],
            [
                'first_name' => 'Administrador',
                'last_name' => 'Sistema',
                'username' => 'admin',
                'password_hash' => Hash::make('admin123'),
                'is_active' => true,
            ]
        );
        $adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        // 3. Institución
        $institution = Institution::firstOrCreate(
            ['name' => 'Liceo Nacional de Prueba'],
            [
                'dane_code' => '123456789',
                'nit' => '123456789-0',
                'resolution' => 'Resolución 001 de 2024',
                'address' => 'Calle Falsa 123',
                'phone' => '1234567',
                'email' => 'contacto@liceonacional.edu.co',
                'city' => 'Bogotá',
                'department' => 'Cundinamarca',
                'is_active' => true
            ]
        );

        // 4. Sistema de Calificación
        $gradingSystem = GradingSystem::firstOrCreate(
            ['name' => 'Escala Nacional 0-5'],
            [
                'type' => 'QUANTITATIVE',
                'min_value' => 0.00,
                'max_value' => 5.00,
                'passing_score' => 3.00,
                'decimal_places' => 2,
                'is_active' => true
            ]
        );

        // Escalas de calificación
        $scales = [
            ['name' => 'Superior', 'abbreviation' => 'S', 'min_score' => 4.60, 'max_score' => 5.00, 'numeric_equivalent' => 4.8, 'is_passing' => true],
            ['name' => 'Alto',     'abbreviation' => 'A', 'min_score' => 4.00, 'max_score' => 4.59, 'numeric_equivalent' => 4.3, 'is_passing' => true],
            ['name' => 'Básico',   'abbreviation' => 'B', 'min_score' => 3.00, 'max_score' => 3.99, 'numeric_equivalent' => 3.5, 'is_passing' => true],
            ['name' => 'Bajo',     'abbreviation' => 'Ba', 'min_score' => 0.00, 'max_score' => 2.99, 'numeric_equivalent' => 1.5, 'is_passing' => false],
        ];

        foreach ($scales as $scale) {
            GradingScale::firstOrCreate(
                ['grading_system_id' => $gradingSystem->id, 'name' => $scale['name']],
                $scale
            );
        }

        // 5. Año Académico
        $academicYear = AcademicYear::firstOrCreate(
            ['year' => 2026],
            [
                'status' => 'ACTIVE',
                'grading_system_id' => $gradingSystem->id,
                'start_date' => now()->setDate(2026, 1, 15),
                'end_date' => now()->setDate(2026, 11, 30),
                'is_active' => true
            ]
        );

        // Periodos
        $periodsData = [
            ['number' => 1, 'name' => 'Primer Periodo', 'percentage' => 25.00, 'start_date' => '2026-01-15', 'end_date' => '2026-04-15'],
            ['number' => 2, 'name' => 'Segundo Periodo', 'percentage' => 25.00, 'start_date' => '2026-04-16', 'end_date' => '2026-07-15'],
            ['number' => 3, 'name' => 'Tercer Periodo', 'percentage' => 25.00, 'start_date' => '2026-07-16', 'end_date' => '2026-10-15'],
            ['number' => 4, 'name' => 'Cuarto Periodo', 'percentage' => 25.00, 'start_date' => '2026-10-16', 'end_date' => '2026-11-30'],
        ];
        $periods = [];
        foreach ($periodsData as $data) {
            $period = Period::firstOrCreate(
                ['academic_year_id' => $academicYear->id, 'number' => $data['number']],
                array_merge($data, ['status' => 'ACTIVE', 'is_active' => true])
            );
            $periods[] = $period;
        }

        // 6. Áreas y Materias
        $areaMath = Area::firstOrCreate(
            ['name' => 'Matemáticas y Ciencias Naturales'],
            ['description' => 'Área de matemáticas y ciencias', 'is_active' => true]
        );
        $areaLang = Area::firstOrCreate(
            ['name' => 'Lenguaje y Humanidades'],
            ['description' => 'Área de lenguaje y humanidades', 'is_active' => true]
        );

        $math = Subject::firstOrCreate(
            ['code' => 'MAT'],
            ['name' => 'Matemáticas', 'description' => 'Matemáticas básicas', 'area_id' => $areaMath->id, 'is_active' => true]
        );
        $spanish = Subject::firstOrCreate(
            ['code' => 'ESP'],
            ['name' => 'Lengua Castellana', 'description' => 'Lenguaje y comunicación', 'area_id' => $areaLang->id, 'is_active' => true]
        );
        $science = Subject::firstOrCreate(
            ['code' => 'CIE'],
            ['name' => 'Ciencias Naturales', 'description' => 'Ciencias básicas', 'area_id' => $areaMath->id, 'is_active' => true]
        );
        $social = Subject::firstOrCreate(
            ['code' => 'SOC'],
            ['name' => 'Ciencias Sociales', 'description' => 'Ciencias sociales', 'area_id' => $areaLang->id, 'is_active' => true]
        );

        // 7. Grados
        $course6 = Course::firstOrCreate(
            ['name' => 'Sexto'],
            ['level' => 6, 'description' => 'Grado sexto de básica secundaria', 'is_active' => true]
        );
        $course7 = Course::firstOrCreate(
            ['name' => 'Séptimo'],
            ['level' => 7, 'description' => 'Grado séptimo de básica secundaria', 'is_active' => true]
        );

        // 8. CourseSubject (Grado-Materia)
        $csMath6 = CourseSubject::firstOrCreate(
            ['course_id' => $course6->id, 'subject_id' => $math->id],
            ['weekly_hours' => 4, 'annual_hours' => 160, 'passing_score' => 3.0, 'is_required' => true, 'is_active' => true]
        );
        $csSpanish6 = CourseSubject::firstOrCreate(
            ['course_id' => $course6->id, 'subject_id' => $spanish->id],
            ['weekly_hours' => 5, 'annual_hours' => 200, 'passing_score' => 3.0, 'is_required' => true, 'is_active' => true]
        );
        $csScience6 = CourseSubject::firstOrCreate(
            ['course_id' => $course6->id, 'subject_id' => $science->id],
            ['weekly_hours' => 3, 'annual_hours' => 120, 'passing_score' => 3.0, 'is_required' => true, 'is_active' => true]
        );
        $csSocial6 = CourseSubject::firstOrCreate(
            ['course_id' => $course6->id, 'subject_id' => $social->id],
            ['weekly_hours' => 2, 'annual_hours' => 80, 'passing_score' => 3.0, 'is_required' => true, 'is_active' => true]
        );

        // 9. Docentes
        $teachersData = [
            ['first_name' => 'Juan', 'last_name' => 'Pérez', 'email' => 'juan.perez@prueba.com', 'username' => 'jperez', 'document' => '1010101010', 'phone' => '3001234567'],
            ['first_name' => 'María', 'last_name' => 'González', 'email' => 'maria.gonzalez@prueba.com', 'username' => 'mgonzalez', 'document' => '2020202020', 'phone' => '3009876543'],
        ];
        $teachers = [];
        foreach ($teachersData as $data) {
            $userTeacher = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'username' => $data['username'],
                    'password_hash' => Hash::make('docente123'),
                    'is_active' => true,
                ]
            );
            $userTeacher->roles()->syncWithoutDetaching([$teacherRole->id]);

            $teacher = Teacher::firstOrCreate(
                ['user_id' => $userTeacher->id],
                ['document' => $data['document'], 'phone' => $data['phone'], 'is_active' => true]
            );
            $teachers[] = $teacher;
        }

        // 10. Secciones
        $section6A = Section::firstOrCreate(
            ['name' => '6-A', 'course_id' => $course6->id, 'academic_year_id' => $academicYear->id],
            [
                'capacity' => 30,
                'shift' => 'MORNING',
                'director_teacher_id' => $teachers[0]->id,
                'is_active' => true
            ]
        );
        $section6B = Section::firstOrCreate(
            ['name' => '6-B', 'course_id' => $course6->id, 'academic_year_id' => $academicYear->id],
            [
                'capacity' => 30,
                'shift' => 'MORNING',
                'director_teacher_id' => $teachers[1]->id,
                'is_active' => true
            ]
        );

        // 11. Asignaciones Académicas
        $assignments = [];
        $assignments[] = AcademicAssignment::firstOrCreate(
            ['academic_year_id' => $academicYear->id, 'course_subject_id' => $csMath6->id, 'section_id' => $section6A->id],
            ['teacher_id' => $teachers[0]->id, 'is_active' => true]
        );
        $assignments[] = AcademicAssignment::firstOrCreate(
            ['academic_year_id' => $academicYear->id, 'course_subject_id' => $csSpanish6->id, 'section_id' => $section6A->id],
            ['teacher_id' => $teachers[1]->id, 'is_active' => true]
        );
        $assignments[] = AcademicAssignment::firstOrCreate(
            ['academic_year_id' => $academicYear->id, 'course_subject_id' => $csScience6->id, 'section_id' => $section6A->id],
            ['teacher_id' => $teachers[0]->id, 'is_active' => true]
        );
        $assignments[] = AcademicAssignment::firstOrCreate(
            ['academic_year_id' => $academicYear->id, 'course_subject_id' => $csSocial6->id, 'section_id' => $section6A->id],
            ['teacher_id' => $teachers[1]->id, 'is_active' => true]
        );

        // 12. Estudiantes, Acudientes y Matrículas
        $studentsData = [
            [
                'first_name' => 'Ana', 'last_name' => 'Gómez', 'email' => 'ana.gomez@prueba.com', 'username' => 'agomez',
                'document' => '1111111111', 'birth_date' => '2014-05-15', 'phone' => '3011111111',
                'guardian' => ['first_name' => 'Carlos', 'last_name' => 'Gómez', 'email' => 'carlos.gomez@prueba.com', 'username' => 'cgomez', 'document' => '5555555555', 'phone' => '3055555555', 'relationship' => 'Padre']
            ],
            [
                'first_name' => 'Pedro', 'last_name' => 'Ruiz', 'email' => 'pedro.ruiz@prueba.com', 'username' => 'pruiz',
                'document' => '2222222222', 'birth_date' => '2014-08-22', 'phone' => '3022222222',
                'guardian' => ['first_name' => 'Martha', 'last_name' => 'Ruiz', 'email' => 'martha.ruiz@prueba.com', 'username' => 'mruiz', 'document' => '6666666666', 'phone' => '3066666666', 'relationship' => 'Madre']
            ],
            [
                'first_name' => 'Luisa', 'last_name' => 'Cano', 'email' => 'luisa.cano@prueba.com', 'username' => 'lcano',
                'document' => '3333333333', 'birth_date' => '2014-03-10', 'phone' => '3033333333',
                'guardian' => ['first_name' => 'Roberto', 'last_name' => 'Cano', 'email' => 'roberto.cano@prueba.com', 'username' => 'rcano', 'document' => '7777777777', 'phone' => '3077777777', 'relationship' => 'Padre']
            ],
        ];

        $enrollments = [];
        foreach ($studentsData as $data) {
            // Crear Usuario Estudiante
            $userStudent = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'username' => $data['username'],
                    'password_hash' => Hash::make('estudiante123'),
                    'is_active' => true,
                ]
            );
            $userStudent->roles()->syncWithoutDetaching([$studentRole->id]);

            // Crear Estudiante
            $student = Student::firstOrCreate(
                ['user_id' => $userStudent->id],
                ['document' => $data['document'], 'birth_date' => $data['birth_date'], 'phone' => $data['phone'], 'is_active' => true]
            );

            // Crear Usuario Acudiente
            $guardianUserData = $data['guardian'];
            $userGuardian = User::firstOrCreate(
                ['email' => $guardianUserData['email']],
                [
                    'first_name' => $guardianUserData['first_name'],
                    'last_name' => $guardianUserData['last_name'],
                    'username' => $guardianUserData['username'],
                    'password_hash' => Hash::make('acudiente123'),
                    'is_active' => true,
                ]
            );
            $userGuardian->roles()->syncWithoutDetaching([$guardianRole->id]);

            // Crear Acudiente
            $guardian = Guardian::firstOrCreate(
                ['user_id' => $userGuardian->id],
                [
                    'document' => $guardianUserData['document'],
                    'phone' => $guardianUserData['phone'],
                    'relationship' => $guardianUserData['relationship'],
                    'address' => 'Calle Principal 456, Bogotá',
                    'is_active' => true
                ]
            );

            // Asociar Estudiante y Acudiente
            StudentGuardian::firstOrCreate(
                ['student_id' => $student->id, 'guardian_id' => $guardian->id],
                ['is_primary' => true, 'is_active' => true]
            );

            // Matricular Estudiante
            $enrollment = Enrollment::firstOrCreate(
                ['student_id' => $student->id, 'section_id' => $section6A->id, 'academic_year_id' => $academicYear->id],
                ['status' => 'ACTIVE', 'enrollment_date' => now(), 'list_number' => rand(1, 30), 'is_active' => true]
            );
            $enrollments[] = $enrollment;
        }

        // 13. Actividades y Notas (Primer Periodo)
        $period1 = $periods[0];
        foreach ($assignments as $assignment) {
            $activities = [
                ['name' => 'Taller 1', 'type' => 'Taller', 'percentage' => 30, 'max_score' => 5.0, 'due_date' => '2026-02-15', 'calculation_type' => 'PERCENTAGE'],
                ['name' => 'Examen Parcial', 'type' => 'Examen', 'percentage' => 40, 'max_score' => 5.0, 'due_date' => '2026-03-20', 'calculation_type' => 'PERCENTAGE'],
                ['name' => 'Proyecto Final', 'type' => 'Proyecto', 'percentage' => 30, 'max_score' => 5.0, 'due_date' => '2026-04-10', 'calculation_type' => 'PERCENTAGE'],
            ];

            foreach ($activities as $actData) {
                $activity = Activity::firstOrCreate(
                    ['assignment_id' => $assignment->id, 'period_id' => $period1->id, 'name' => $actData['name']],
                    array_merge($actData, ['is_active' => true])
                );

                foreach ($enrollments as $enrollment) {
                    Grade::firstOrCreate(
                        ['enrollment_id' => $enrollment->id, 'activity_id' => $activity->id],
                        [
                            'course_subject_id' => $assignment->course_subject_id,
                            'value' => rand(20, 50) / 10,
                            'graded_by' => $assignment->teacher->user->id
                        ]
                    );
                }
            }
        }

        // 14. Observaciones de Informe
        foreach ($enrollments as $enrollment) {
            ReportObservation::firstOrCreate(
                ['enrollment_id' => $enrollment->id, 'period_id' => $period1->id, 'teacher_id' => $teachers[0]->id],
                [
                    'type' => 'GENERAL',
                    'observation' => 'Estudiante con buen desempeño académico y comportamiento destacado.',
                ]
            );
        }
    }
}
