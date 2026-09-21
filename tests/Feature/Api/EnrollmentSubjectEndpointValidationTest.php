<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\Guardian;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentSubjectEndpointValidationTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private User $admin;
    private AcademicYear $academicYear;
    private Course $course;
    private Section $section;
    private Subject $subject1;
    private CourseSubject $courseSubject1;
    private User $studentUser;
    private Student $student;
    private Enrollment $enrollment;
    private EnrollmentSubject $enrollmentSubject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        $this->institution = Institution::create(['name' => 'Institucion H-MAT-02', 'is_active' => true]);

        $this->admin = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Admin',
            'last_name'      => 'Test',
            'email'          => 'admin.hmat02@test.com',
            'username'       => 'admin_hmat02',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->admin->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        $gradingSystem = \App\Models\GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema HMAT02',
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
            'name'           => 'Grado Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_id'        => $this->course->id,
            'name'             => '9-A',
            'capacity'         => 30,
            'is_active'        => true,
        ]);

        $area = \App\Models\Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Ciencias Naturales',
            'is_active'      => true,
        ]);

        $this->subject1 = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Biología',
            'code'           => 'BIO-01',
            'is_active'      => true,
        ]);

        $this->courseSubject1 = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subject1->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        $this->studentUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Prueba',
            'email'          => 'estudiante.hmat02@test.com',
            'username'       => 'estudiante_hmat02',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->studentUser->id,
            'document'       => '99887766',
            'is_active'      => true,
        ]);

        $this->enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-20',
        ]);

        $this->enrollmentSubject = EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->courseSubject1->id,
            'type'              => 'REGULAR',
            'status'            => 'APPROVED',
            'is_active'         => true,
        ]);
    }

    /**
     * 1. GET /api/enrollments/{enrollment}/subjects (ADMINISTRADOR)
     * - Puede consultar las materias de una matrícula de su institución
     * - Devuelve HTTP 200
     * - No lanza RelationNotFoundException
     * - Devuelve las materias esperadas
     * - Conserva course_subject, subject y course
     */
    public function test_index_admin_can_view_subjects_of_own_institution(): void
    {
        $response = $this->actingAs($this->admin)->getJson("/api/enrollments/{$this->enrollment->id}/subjects");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'enrollment_id',
                        'course_subject_id',
                        'type',
                        'status',
                        'is_active',
                        'course_subject' => [
                            'id',
                            'course_id',
                            'subject_id',
                            'subject' => [
                                'id',
                                'name',
                            ],
                            'course' => [
                                'id',
                                'name',
                            ],
                        ],
                    ],
                ],
            ]);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($this->enrollmentSubject->id, $data[0]['id']);
        $this->assertEquals('Biología', $data[0]['course_subject']['subject']['name']);
        $this->assertEquals('Grado Noveno', $data[0]['course_subject']['course']['name']);
    }

    /**
     * 2. GET /api/enrollments/{enrollment}/subjects (DOCENTE)
     * - Debe mantener el comportamiento que permita actualmente la EnrollmentPolicy (HTTP 200)
     */
    public function test_index_teacher_can_view_subjects_per_policy(): void
    {
        $teacherUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Docente',
            'last_name'      => 'Prueba',
            'email'          => 'docente.hmat02@test.com',
            'username'       => 'docente_hmat02',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $teacherUser->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);

        Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => 'DOC-12345',
            'is_active'      => true,
        ]);

        $response = $this->actingAs($teacherUser)->getJson("/api/enrollments/{$this->enrollment->id}/subjects");

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    /**
     * 3. GET /api/enrollments/{enrollment}/subjects (ESTUDIANTE)
     * - Puede consultar las materias de su propia matrícula
     */
    public function test_index_student_can_view_own_enrollment_subjects(): void
    {
        $response = $this->actingAs($this->studentUser)->getJson("/api/enrollments/{$this->enrollment->id}/subjects");

        $response->assertStatus(200);
        $this->assertEquals($this->enrollmentSubject->id, $response->json('data.0.id'));
    }

    /**
     * 4. GET /api/enrollments/{enrollment}/subjects (ESTUDIANTE)
     * - NO puede consultar las materias de otra matrícula de la misma institución (403)
     */
    public function test_index_student_cannot_view_other_student_enrollment_subjects(): void
    {
        // Crear segundo estudiante con su matrícula en la misma institución
        $studentUser2 = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Otro',
            'last_name'      => 'Estudiante',
            'email'          => 'otro.estudiante@test.com',
            'username'       => 'otro_estudiante',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $studentUser2->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $student2 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser2->id,
            'document'       => '11223344',
            'is_active'      => true,
        ]);

        $enrollment2 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student2->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-20',
        ]);

        // Estudiante 1 intenta consultar matrícula de Estudiante 2
        $response = $this->actingAs($this->studentUser)->getJson("/api/enrollments/{$enrollment2->id}/subjects");

        $response->assertStatus(403);
    }

    /**
     * 5. GET /api/enrollments/{enrollment}/subjects (ACUDIENTE)
     * - Puede consultar las materias de una matrícula de su estudiante vinculado
     */
    public function test_index_guardian_can_view_linked_student_subjects(): void
    {
        $guardianUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Acudiente',
            'last_name'      => 'Prueba',
            'email'          => 'acudiente.hmat02@test.com',
            'username'       => 'acudiente_hmat02',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $guardianUser->roles()->attach(Role::where('name', 'ACUDIENTE')->first()->id);

        $guardian = Guardian::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $guardianUser->id,
            'document'       => '55443322',
            'is_active'      => true,
        ]);

        // Vincular con student 1
        $guardian->students()->attach($this->student->id, ['is_primary' => true]);

        $response = $this->actingAs($guardianUser)->getJson("/api/enrollments/{$this->enrollment->id}/subjects");

        $response->assertStatus(200);
        $this->assertEquals($this->enrollmentSubject->id, $response->json('data.0.id'));
    }

    /**
     * 6. GET /api/enrollments/{enrollment}/subjects (ACUDIENTE)
     * - NO puede consultar las materias de otro estudiante no vinculado (403)
     */
    public function test_index_guardian_cannot_view_unlinked_student_subjects(): void
    {
        $guardianUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Acudiente',
            'last_name'      => 'Ajeno',
            'email'          => 'acudiente.ajeno@test.com',
            'username'       => 'acudiente_ajeno',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $guardianUser->roles()->attach(Role::where('name', 'ACUDIENTE')->first()->id);

        Guardian::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $guardianUser->id,
            'document'       => '77665544',
            'is_active'      => true,
        ]);
        // No vincular a ningún estudiante

        $response = $this->actingAs($guardianUser)->getJson("/api/enrollments/{$this->enrollment->id}/subjects");

        $response->assertStatus(403);
    }

    /**
     * 7. GET /api/enrollments/{enrollment}/subjects (MULTITENANT)
     * - Una matrícula de otra institución no debe ser accesible (404 por BelongsToInstitution o 403 por Policy)
     */
    public function test_index_cross_tenant_access_is_forbidden(): void
    {
        $institutionB = Institution::create(['name' => 'Institucion B', 'is_active' => true]);

        $adminB = User::create([
            'institution_id' => $institutionB->id,
            'first_name'     => 'Admin B',
            'last_name'      => 'Institucion B',
            'email'          => 'admin.b@test.com',
            'username'       => 'admin_b',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $adminB->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        // Admin B intenta consultar materias de matrícula en Institución A
        $response = $this->actingAs($adminB)->getJson("/api/enrollments/{$this->enrollment->id}/subjects");

        $this->assertTrue(in_array($response->status(), [403, 404]), 'Cross-tenant request must be rejected with 403 or 404');
    }

    /**
     * 8. GET /api/enrollment-subjects/{enrollmentSubject}
     * - Devuelve HTTP 200
     * - No lanza error de relación
     */
    public function test_show_enrollment_subject_returns_200_and_loads_relations(): void
    {
        $response = $this->actingAs($this->admin)->getJson("/api/enrollment-subjects/{$this->enrollmentSubject->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'enrollment_id',
                    'course_subject_id',
                    'type',
                    'status',
                    'is_active',
                    'course_subject' => [
                        'id',
                        'subject' => [
                            'id',
                            'name',
                        ],
                    ],
                ],
            ]);

        $this->assertEquals($this->enrollmentSubject->id, $response->json('data.id'));
        $this->assertEquals('Biología', $response->json('data.course_subject.subject.name'));
    }

    /**
     * 9. PATCH /api/enrollment-subjects/{enrollmentSubject}/deactivate
     * - Mantiene el comportamiento actual
     * - No lanza error por rotationGroup
     */
    public function test_deactivate_enrollment_subject_succeeds_without_rotation_group_error(): void
    {
        $response = $this->actingAs($this->admin)->patchJson("/api/enrollment-subjects/{$this->enrollmentSubject->id}/deactivate");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $this->enrollmentSubject->id)
            ->assertJsonPath('data.is_active', false);

        $this->assertFalse($this->enrollmentSubject->fresh()->is_active);
    }

    /**
     * 10. PATCH /api/enrollment-subjects/{enrollmentSubject}/activate
     * - Mantiene el comportamiento actual
     * - No lanza error por rotationGroup
     */
    public function test_activate_enrollment_subject_succeeds_without_rotation_group_error(): void
    {
        // Primero desactivamos directamente
        $this->enrollmentSubject->update(['is_active' => false]);
        $this->assertFalse($this->enrollmentSubject->fresh()->is_active);

        $response = $this->actingAs($this->admin)->patchJson("/api/enrollment-subjects/{$this->enrollmentSubject->id}/activate");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $this->enrollmentSubject->id)
            ->assertJsonPath('data.is_active', true);

        $this->assertTrue($this->enrollmentSubject->fresh()->is_active);
    }
}
