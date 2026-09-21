<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentCreationValidationTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private User $admin;
    private AcademicYear $academicYear;
    private Course $course;
    private Section $section;
    private Subject $subject;
    private CourseSubject $courseSubject;
    private Student $activeStudent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        $this->institution = Institution::create(['name' => 'Institucion H-MAT-06', 'is_active' => true]);

        $this->admin = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Admin',
            'last_name'      => 'HMAT06',
            'email'          => 'admin.hmat06@test.com',
            'username'       => 'admin_hmat06',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->admin->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        $gradingSystem = \App\Models\GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema HMAT06',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-11-30',
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado Sexto',
            'level'          => 6,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_id'        => $this->course->id,
            'name'             => '6-A',
            'capacity'         => 2,
            'is_active'        => true,
        ]);

        $area = \App\Models\Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Ciencias',
            'is_active'      => true,
        ]);

        $this->subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Ciencias Naturales',
            'code'           => 'CN-06',
            'is_active'      => true,
        ]);

        $this->courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subject->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        $user1 = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Activo',
            'email'          => 'estudiante.activo@test.com',
            'username'       => 'estudiante_activo',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $user1->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->activeStudent = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $user1->id,
            'document'       => 'DOC-ACT-01',
            'is_active'      => true,
        ]);
    }

    /**
     * 1. Crear matrícula con estudiante ACTIVO + sección ACTIVA -> funciona (201)
     */
    public function test_create_enrollment_with_active_student_and_active_section_succeeds(): void
    {
        $payload = [
            'student_id'      => $this->activeStudent->id,
            'section_id'      => $this->section->id,
            'enrollment_date' => '2026-01-15',
        ];

        $response = $this->actingAs($this->admin)->postJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments",
            $payload
        );

        $response->assertStatus(201)
            ->assertJsonPath('student.id', $this->activeStudent->id)
            ->assertJsonPath('section.id', $this->section->id)
            ->assertJsonPath('status', 'ACTIVE');

        $this->assertDatabaseHas('enrollments', [
            'student_id'       => $this->activeStudent->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
        ]);
    }

    /**
     * 2. Crear matrícula con estudiante INACTIVO -> debe ser rechazado (422)
     */
    public function test_create_enrollment_with_inactive_student_is_rejected(): void
    {
        $userInactive = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Inactivo',
            'email'          => 'estudiante.inactivo@test.com',
            'username'       => 'estudiante_inactivo',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $userInactive->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $inactiveStudent = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userInactive->id,
            'document'       => 'DOC-INACT-01',
            'is_active'      => false,
        ]);

        $payload = [
            'student_id'      => $inactiveStudent->id,
            'section_id'      => $this->section->id,
            'enrollment_date' => '2026-01-15',
        ];

        $response = $this->actingAs($this->admin)->postJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments",
            $payload
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['student_id']);

        $this->assertDatabaseMissing('enrollments', [
            'student_id' => $inactiveStudent->id,
        ]);
    }

    /**
     * 3. Crear matrícula con sección INACTIVA -> debe ser rechazado (422)
     */
    public function test_create_enrollment_with_inactive_section_is_rejected(): void
    {
        $inactiveSection = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_id'        => $this->course->id,
            'name'             => '6-B-INACTIVA',
            'capacity'         => 30,
            'is_active'        => false,
        ]);

        $payload = [
            'student_id'      => $this->activeStudent->id,
            'section_id'      => $inactiveSection->id,
            'enrollment_date' => '2026-01-15',
        ];

        $response = $this->actingAs($this->admin)->postJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments",
            $payload
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['section_id']);

        $this->assertDatabaseMissing('enrollments', [
            'student_id' => $this->activeStudent->id,
            'section_id' => $inactiveSection->id,
        ]);
    }

    /**
     * 4. Crear matrícula con estudiante de otra institución -> rechazado (422)
     */
    public function test_create_enrollment_with_student_from_another_institution_is_rejected(): void
    {
        $instB = Institution::create(['name' => 'Institucion B', 'is_active' => true]);
        $userB = User::create([
            'institution_id' => $instB->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'B',
            'email'          => 'estudiante.b@test.com',
            'username'       => 'estudiante_b',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $userB->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $studentB = Student::create([
            'institution_id' => $instB->id,
            'user_id'        => $userB->id,
            'document'       => 'DOC-B-01',
            'is_active'      => true,
        ]);

        $payload = [
            'student_id'      => $studentB->id,
            'section_id'      => $this->section->id,
            'enrollment_date' => '2026-01-15',
        ];

        $response = $this->actingAs($this->admin)->postJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments",
            $payload
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['student_id']);
    }

    /**
     * 5. Crear matrícula con sección de otra institución -> rechazado (422)
     */
    public function test_create_enrollment_with_section_from_another_institution_is_rejected(): void
    {
        $instB = Institution::create(['name' => 'Institucion B', 'is_active' => true]);
        $gradingB = \App\Models\GradingSystem::create([
            'institution_id' => $instB->id,
            'name'           => 'Sistema B',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);
        $yearB = AcademicYear::create([
            'institution_id'    => $instB->id,
            'grading_system_id' => $gradingB->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-11-30',
        ]);
        $courseB = Course::create([
            'institution_id' => $instB->id,
            'name'           => 'Curso B',
            'level'          => 6,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);
        $sectionB = Section::create([
            'institution_id'   => $instB->id,
            'academic_year_id' => $yearB->id,
            'course_id'        => $courseB->id,
            'name'             => '6-B-EXT',
            'capacity'         => 30,
            'is_active'        => true,
        ]);

        $payload = [
            'student_id'      => $this->activeStudent->id,
            'section_id'      => $sectionB->id,
            'enrollment_date' => '2026-01-15',
        ];

        $response = $this->actingAs($this->admin)->postJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments",
            $payload
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['section_id']);
    }

    /**
     * 6. Crear matrícula con sección de otro año académico -> rechazado (422)
     */
    public function test_create_enrollment_with_section_from_different_academic_year_is_rejected(): void
    {
        $year2025 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->academicYear->grading_system_id,
            'year'              => 2025,
            'status'            => 'CLOSED',
            'start_date'        => '2025-01-01',
            'end_date'          => '2025-11-30',
        ]);

        $section2025 = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $year2025->id,
            'course_id'        => $this->course->id,
            'name'             => '6-A-2025',
            'capacity'         => 30,
            'is_active'        => true,
        ]);

        $payload = [
            'student_id'      => $this->activeStudent->id,
            'section_id'      => $section2025->id,
            'enrollment_date' => '2026-01-15',
        ];

        $response = $this->actingAs($this->admin)->postJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments",
            $payload
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['section_id']);
    }

    /**
     * 7. Verificar que capacidad de sección siga funcionando
     */
    public function test_section_capacity_limit_is_enforced(): void
    {
        // La sección tiene capacidad = 2
        // Creamos primer estudiante y matrícula
        Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->activeStudent->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-15',
        ]);

        // Creamos segundo estudiante y matrícula
        $user2 = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Dos',
            'email'          => 'estudiante.dos@test.com',
            'username'       => 'estudiante_dos',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $student2 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $user2->id,
            'document'       => 'DOC-ACT-02',
            'is_active'      => true,
        ]);
        Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student2->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-15',
        ]);

        // Tercer estudiante intenta matricularse en sección de capacidad 2
        $user3 = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Tres',
            'email'          => 'estudiante.tres@test.com',
            'username'       => 'estudiante_tres',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $student3 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $user3->id,
            'document'       => 'DOC-ACT-03',
            'is_active'      => true,
        ]);

        $payload = [
            'student_id'      => $student3->id,
            'section_id'      => $this->section->id,
            'enrollment_date' => '2026-01-15',
        ];

        $response = $this->actingAs($this->admin)->postJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments",
            $payload
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['section_id']);
    }

    /**
     * 8. Verificar que la generación automática de EnrollmentSubjects siga funcionando
     */
    public function test_automatic_enrollment_subjects_generation_works_on_valid_enrollment(): void
    {
        $payload = [
            'student_id'      => $this->activeStudent->id,
            'section_id'      => $this->section->id,
            'enrollment_date' => '2026-01-15',
        ];

        $response = $this->actingAs($this->admin)->postJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments",
            $payload
        );

        $response->assertStatus(201);
        $enrollmentId = $response->json('id');

        $this->assertDatabaseHas('enrollment_subjects', [
            'enrollment_id'     => $enrollmentId,
            'course_subject_id' => $this->courseSubject->id,
            'is_active'         => 1,
        ]);
    }

    /**
     * 9. Verificar que retiro y eliminación de matrículas no hayan sido modificados
     */
    public function test_withdraw_and_destroy_enrollment_remain_functional(): void
    {
        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->activeStudent->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-15',
        ]);

        // Retiro
        $withdrawResponse = $this->actingAs($this->admin)->postJson(
            "/api/enrollments/{$enrollment->id}/withdraw"
        );
        $withdrawResponse->assertStatus(200);
        $this->assertEquals('WITHDRAWN', $enrollment->fresh()->status);

        // Eliminación
        $deleteResponse = $this->actingAs($this->admin)->deleteJson(
            "/api/enrollments/{$enrollment->id}"
        );
        $deleteResponse->assertStatus(200);
        $this->assertDatabaseMissing('enrollments', ['id' => $enrollment->id]);
    }
}
