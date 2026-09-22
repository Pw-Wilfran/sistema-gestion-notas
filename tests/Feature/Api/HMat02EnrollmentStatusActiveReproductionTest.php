<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests de Regresión para H-MAT-02:
 * Sincronización estricta entre `Enrollment.status` e `Enrollment.is_active`
 *
 * Invariante aprobada:
 * is_active = (status === 'ACTIVE')
 *
 * Casos cubiertos:
 * 1. Creación: status = ACTIVE, is_active = true
 * 2. PUT con status = INACTIVE: status = INACTIVE, is_active = false
 * 3. PUT con status = CLOSED: status = CLOSED, is_active = false
 * 4. PUT con status = WITHDRAWN: status = WITHDRAWN, is_active = false
 * 5. Reactivación mediante PUT: INACTIVE -> ACTIVE, is_active = true
 * 6. POST /withdraw: status = WITHDRAWN, is_active = false
 * 7. Enrollment::active():
 *    - Matrícula ACTIVE aparece en el scope
 *    - Matrícula INACTIVE no aparece
 *    - Matrícula CLOSED no aparece
 *    - Matrícula WITHDRAWN no aparece
 * 8. El cliente no puede forzar is_active = true al enviar status = INACTIVE
 */
class HMat02EnrollmentStatusActiveReproductionTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private AcademicYear $academicYear;
    private Section $section;
    private CourseSubject $courseSubject;
    private User $adminUser;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        $this->institution = Institution::create([
            'name'      => 'Institución H-MAT-02',
            'is_active' => true,
        ]);

        $gradingSystem = \App\Models\GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Cuantitativo HMAT02',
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

        $course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_id'        => $course->id,
            'name'             => '9-A',
            'capacity'         => 30,
            'is_active'        => true,
        ]);

        $area = \App\Models\Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Ciencias',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Biología',
            'code'           => 'BIO-09',
            'is_active'      => true,
        ]);

        $this->courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        $this->adminUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Admin',
            'last_name'      => 'General',
            'email'          => 'admin.hmat02@test.com',
            'username'       => 'admin_hmat02',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->adminUser->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        $studentUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Prueba',
            'email'          => 'estudiante.prueba@test.com',
            'username'       => 'estudiante_prueba',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser->id,
            'document'       => 'DOC-EST-02',
            'is_active'      => true,
        ]);
    }

    /**
     * 1. Creación: status = ACTIVE, is_active = true
     */
    public function test_case_1_initial_creation_has_status_active_and_is_active_true(): void
    {
        $response = $this->actingAs($this->adminUser)->postJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments",
            [
                'student_id'      => $this->student->id,
                'section_id'      => $this->section->id,
                'enrollment_date' => '2026-02-01',
            ]
        );

        $response->assertStatus(201);

        $enrollment = Enrollment::findOrFail($response->json('id'));

        $this->assertSame('ACTIVE', $enrollment->status);
        $this->assertTrue($enrollment->is_active);
    }

    /**
     * 2. PUT con status = INACTIVE: status = INACTIVE, is_active = false
     */
    public function test_case_2_put_status_inactive_synchronizes_is_active_false(): void
    {
        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'status' => 'INACTIVE',
            ]
        );

        $response->assertStatus(200);

        $enrollment->refresh();

        $this->assertSame('INACTIVE', $enrollment->status);
        $this->assertFalse($enrollment->is_active);
    }

    /**
     * 3. PUT con status = CLOSED: status = CLOSED, is_active = false
     */
    public function test_case_3_put_status_closed_synchronizes_is_active_false(): void
    {
        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'status' => 'CLOSED',
            ]
        );

        $response->assertStatus(200);

        $enrollment->refresh();

        $this->assertSame('CLOSED', $enrollment->status);
        $this->assertFalse($enrollment->is_active);
    }

    /**
     * 4. PUT con status = WITHDRAWN: status = WITHDRAWN, is_active = false
     */
    public function test_case_4_put_status_withdrawn_synchronizes_is_active_false(): void
    {
        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'status' => 'WITHDRAWN',
            ]
        );

        $response->assertStatus(200);

        $enrollment->refresh();

        $this->assertSame('WITHDRAWN', $enrollment->status);
        $this->assertFalse($enrollment->is_active);
    }

    /**
     * 5. Reactivación mediante PUT: INACTIVE -> ACTIVE, is_active = true
     */
    public function test_case_5_reactivation_via_put_changes_inactive_to_active_and_is_active_true(): void
    {
        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'INACTIVE',
            'is_active'        => false,
        ]);

        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'status' => 'ACTIVE',
            ]
        );

        $response->assertStatus(200);

        $enrollment->refresh();

        $this->assertSame('ACTIVE', $enrollment->status);
        $this->assertTrue($enrollment->is_active);
    }

    /**
     * 6. POST /withdraw: status = WITHDRAWN, is_active = false
     */
    public function test_case_6_official_withdraw_endpoint_sets_status_withdrawn_and_is_active_false(): void
    {
        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminUser)->postJson(
            "/api/enrollments/{$enrollment->id}/withdraw"
        );

        $response->assertStatus(200);

        $enrollment->refresh();

        $this->assertSame('WITHDRAWN', $enrollment->status);
        $this->assertFalse($enrollment->is_active);
    }

    /**
     * 7. Enrollment::active():
     *    - Matrícula ACTIVE aparece en el scope
     *    - Matrícula INACTIVE no aparece
     *    - Matrícula CLOSED no aparece
     *    - Matrícula WITHDRAWN no aparece
     */
    public function test_case_7_enrollment_scope_active_only_includes_active_status(): void
    {
        // Crear estudiantes adicionales
        $student2User = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante2',
            'last_name'      => 'Prueba',
            'email'          => 'estudiante2@test.com',
            'username'       => 'estudiante_2',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $student2User->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);
        $student2 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $student2User->id,
            'document'       => 'DOC-EST-2',
            'is_active'      => true,
        ]);

        $student3User = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante3',
            'last_name'      => 'Prueba',
            'email'          => 'estudiante3@test.com',
            'username'       => 'estudiante_3',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $student3User->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);
        $student3 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $student3User->id,
            'document'       => 'DOC-EST-3',
            'is_active'      => true,
        ]);

        $student4User = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante4',
            'last_name'      => 'Prueba',
            'email'          => 'estudiante4@test.com',
            'username'       => 'estudiante_4',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $student4User->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);
        $student4 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $student4User->id,
            'document'       => 'DOC-EST-4',
            'is_active'      => true,
        ]);

        // 1. Matrícula ACTIVE (is_active = true)
        $enrollmentActive = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 2. Matrícula INACTIVE (is_active = false)
        $enrollmentInactive = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student2->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'INACTIVE',
            'is_active'        => false,
        ]);

        // 3. Matrícula CLOSED (is_active = false)
        $enrollmentClosed = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student3->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'CLOSED',
            'is_active'        => false,
        ]);

        // 4. Matrícula WITHDRAWN (is_active = false)
        $enrollmentWithdrawn = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student4->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'WITHDRAWN',
            'is_active'        => false,
        ]);

        $activeIds = Enrollment::where('section_id', $this->section->id)
            ->active()
            ->pluck('id');

        $this->assertTrue($activeIds->contains($enrollmentActive->id), 'La matrícula ACTIVE debe estar en scopeActive()');
        $this->assertFalse($activeIds->contains($enrollmentInactive->id), 'La matrícula INACTIVE no debe estar en scopeActive()');
        $this->assertFalse($activeIds->contains($enrollmentClosed->id), 'La matrícula CLOSED no debe estar en scopeActive()');
        $this->assertFalse($activeIds->contains($enrollmentWithdrawn->id), 'La matrícula WITHDRAWN no debe estar en scopeActive()');
    }

    /**
     * 8. El cliente no puede forzar is_active = true al enviar status = INACTIVE
     */
    public function test_case_8_client_cannot_force_is_active_true_when_sending_inactive_status(): void
    {
        $enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-02-01',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->adminUser)->putJson(
            "/api/enrollments/{$enrollment->id}",
            [
                'status'    => 'INACTIVE',
                'is_active' => true, // El cliente intenta forzar is_active en true
            ]
        );

        $response->assertStatus(200);

        $enrollment->refresh();

        $this->assertSame('INACTIVE', $enrollment->status);
        $this->assertFalse($enrollment->is_active, 'is_active debe ser false derivado de status = INACTIVE');
    }
}
