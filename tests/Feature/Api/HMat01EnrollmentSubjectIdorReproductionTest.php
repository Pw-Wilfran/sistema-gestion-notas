<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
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

/**
 * Tests de Regresión de Seguridad para H-MAT-01:
 * Corrección de IDOR y Aislamiento Cross-Tenant en GET /api/enrollment-subjects/{enrollmentSubject}
 *
 * Casos cubiertos:
 * ESTUDIANTE:
 * 1. Propio EnrollmentSubject -> 200
 * 2. EnrollmentSubject de otro estudiante (misma institución) -> 403
 * 3. EnrollmentSubject de otra institución -> 403
 *
 * ACUDIENTE:
 * 4. EnrollmentSubject de estudiante vinculado -> 200
 * 5. EnrollmentSubject de estudiante no vinculado -> 403
 * 6. EnrollmentSubject de otra institución -> 403
 *
 * ADMINISTRADOR:
 * 7. EnrollmentSubject de estudiante de su institución -> 200
 * 8. EnrollmentSubject de otra institución -> 403
 *
 * DOCENTE:
 * 9. Docente con asignación en la sección -> 200
 * 10. Docente sin asignación en la sección -> 403
 * 11. Docente intentando acceder a otra institución -> 403
 */
class HMat01EnrollmentSubjectIdorReproductionTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institutionA;
    private Institution $institutionB;

    private User $studentUserA;
    private Student $studentA;
    private Enrollment $enrollmentA;
    private EnrollmentSubject $enrollmentSubjectA;

    private User $studentUserB;
    private Student $studentB;
    private Enrollment $enrollmentB;
    private EnrollmentSubject $enrollmentSubjectB;

    private User $guardianUserA;
    private Guardian $guardianA;

    private User $adminUserA;

    private User $teacherUserWithAssignment;
    private User $teacherUserWithoutAssignment;

    private User $studentUserC;
    private Student $studentC;
    private Enrollment $enrollmentC;
    private EnrollmentSubject $enrollmentSubjectC;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        // ==========================================
        // 1. INSTITUCIÓN A
        // ==========================================
        $this->institutionA = Institution::create([
            'name'      => 'Institución Educativa A',
            'is_active' => true,
        ]);

        $gradingSystemA = \App\Models\GradingSystem::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Sistema Cuantitativo A',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $academicYearA = AcademicYear::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $gradingSystemA->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-11-30',
        ]);

        $courseA = Course::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Grado Noveno A',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $sectionA = Section::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $academicYearA->id,
            'course_id'        => $courseA->id,
            'name'             => '9-A',
            'capacity'         => 35,
            'is_active'        => true,
        ]);

        $areaA = \App\Models\Area::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Ciencias Naturales A',
            'is_active'      => true,
        ]);

        $subjectA = Subject::create([
            'institution_id' => $this->institutionA->id,
            'area_id'        => $areaA->id,
            'name'           => 'Biología General',
            'code'           => 'BIO-09',
            'is_active'      => true,
        ]);

        $courseSubjectA = CourseSubject::create([
            'institution_id' => $this->institutionA->id,
            'course_id'      => $courseA->id,
            'subject_id'     => $subjectA->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        // Estudiante A (Institución A)
        $this->studentUserA = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Estudiante A',
            'email'          => 'carlos.estudiante.a@test.com',
            'username'       => 'carlos_a',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->studentUserA->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->studentA = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->studentUserA->id,
            'document'       => 'DOC-EST-A',
            'is_active'      => true,
        ]);

        $this->enrollmentA = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $this->studentA->id,
            'section_id'       => $sectionA->id,
            'academic_year_id' => $academicYearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-20',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        $this->enrollmentSubjectA = EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $courseSubjectA->id,
            'type'              => 'REQUIRED',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);

        // Estudiante B (Institución A - Mismo Tenant)
        $this->studentUserB = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Daniela',
            'last_name'      => 'Estudiante B',
            'email'          => 'daniela.estudiante.b@test.com',
            'username'       => 'daniela_b',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->studentUserB->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->studentB = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->studentUserB->id,
            'document'       => 'DOC-EST-B',
            'is_active'      => true,
        ]);

        $this->enrollmentB = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $this->studentB->id,
            'section_id'       => $sectionA->id,
            'academic_year_id' => $academicYearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-20',
            'list_number'      => 2,
            'is_active'        => true,
        ]);

        $this->enrollmentSubjectB = EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollmentB->id,
            'course_subject_id' => $courseSubjectA->id,
            'type'              => 'REQUIRED',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);

        // Acudiente A (Vinculado únicamente a Estudiante A)
        $this->guardianUserA = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Pedro',
            'last_name'      => 'Acudiente A',
            'email'          => 'pedro.acudiente.a@test.com',
            'username'       => 'pedro_a',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->guardianUserA->roles()->attach(Role::where('name', 'ACUDIENTE')->first()->id);

        $this->guardianA = Guardian::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->guardianUserA->id,
            'document'       => 'DOC-ACU-A',
            'is_active'      => true,
        ]);
        $this->guardianA->students()->attach($this->studentA->id, ['is_primary' => true]);

        // Administrador (Institución A)
        $this->adminUserA = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Admin',
            'last_name'      => 'Institución A',
            'email'          => 'admin.a@test.com',
            'username'       => 'admin_a',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->adminUserA->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        // Docente con asignación en Sección A (Institución A)
        $this->teacherUserWithAssignment = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Docente',
            'last_name'      => 'Asignado A',
            'email'          => 'docente.asignado@test.com',
            'username'       => 'docente_asignado',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->teacherUserWithAssignment->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        $teacherWithAssignment = Teacher::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->teacherUserWithAssignment->id,
            'document'       => 'DOC-TEA-ASIG',
            'is_active'      => true,
        ]);

        AcademicAssignment::create([
            'institution_id'    => $this->institutionA->id,
            'teacher_id'        => $teacherWithAssignment->id,
            'course_subject_id' => $courseSubjectA->id,
            'academic_year_id'  => $academicYearA->id,
            'section_id'        => $sectionA->id,
            'is_active'         => true,
        ]);

        // Docente sin asignación en Sección A (Institución A)
        $this->teacherUserWithoutAssignment = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Docente',
            'last_name'      => 'Sin Asignacion A',
            'email'          => 'docente.sinasig@test.com',
            'username'       => 'docente_sinasig',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->teacherUserWithoutAssignment->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        Teacher::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->teacherUserWithoutAssignment->id,
            'document'       => 'DOC-TEA-SINASIG',
            'is_active'      => true,
        ]);

        // ==========================================
        // 2. INSTITUCIÓN B (Tenant Foráneo)
        // ==========================================
        $this->institutionB = Institution::create([
            'name'      => 'Institución Educativa B (Foránea)',
            'is_active' => true,
        ]);

        $gradingSystemB = \App\Models\GradingSystem::create([
            'institution_id' => $this->institutionB->id,
            'name'           => 'Sistema Cuantitativo B',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $academicYearB = AcademicYear::create([
            'institution_id'    => $this->institutionB->id,
            'grading_system_id' => $gradingSystemB->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-11-30',
        ]);

        $courseB = Course::create([
            'institution_id' => $this->institutionB->id,
            'name'           => 'Grado Noveno B',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $sectionB = Section::create([
            'institution_id'   => $this->institutionB->id,
            'academic_year_id' => $academicYearB->id,
            'course_id'        => $courseB->id,
            'name'             => '9-B',
            'capacity'         => 35,
            'is_active'        => true,
        ]);

        $areaB = \App\Models\Area::create([
            'institution_id' => $this->institutionB->id,
            'name'           => 'Ciencias Naturales B',
            'is_active'      => true,
        ]);

        $subjectB = Subject::create([
            'institution_id' => $this->institutionB->id,
            'area_id'        => $areaB->id,
            'name'           => 'Química',
            'code'           => 'QUI-09',
            'is_active'      => true,
        ]);

        $courseSubjectB = CourseSubject::create([
            'institution_id' => $this->institutionB->id,
            'course_id'      => $courseB->id,
            'subject_id'     => $subjectB->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        // Estudiante C (Institución B)
        $this->studentUserC = User::create([
            'institution_id' => $this->institutionB->id,
            'first_name'     => 'Camilo',
            'last_name'      => 'Estudiante C',
            'email'          => 'camilo.estudiante.c@test.com',
            'username'       => 'camilo_c',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->studentUserC->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->studentC = Student::create([
            'institution_id' => $this->institutionB->id,
            'user_id'        => $this->studentUserC->id,
            'document'       => 'DOC-EST-C',
            'is_active'      => true,
        ]);

        $this->enrollmentC = Enrollment::create([
            'institution_id'   => $this->institutionB->id,
            'student_id'       => $this->studentC->id,
            'section_id'       => $sectionB->id,
            'academic_year_id' => $academicYearB->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-20',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        $this->enrollmentSubjectC = EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollmentC->id,
            'course_subject_id' => $courseSubjectB->id,
            'type'              => 'REQUIRED',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);
    }

    // =========================================================================
    // CASOS ESTUDIANTE (1 - 3)
    // =========================================================================

    /**
     * 1. Estudiante A puede consultar legítimamente su propio EnrollmentSubject -> 200 OK
     */
    public function test_student_can_view_own_enrollment_subject(): void
    {
        $response = $this->actingAs($this->studentUserA)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectA->id}"
        );

        $response->assertStatus(200);
        $this->assertEquals($this->enrollmentSubjectA->id, $response->json('data.id'));
        $this->assertEquals($this->studentA->id, $response->json('data.enrollment.student.id'));
    }

    /**
     * 2. Estudiante A NO puede consultar EnrollmentSubject de Estudiante B (misma institución) -> 403 Forbidden
     */
    public function test_student_forbidden_from_viewing_other_student_enrollment_subject_same_institution(): void
    {
        $response = $this->actingAs($this->studentUserA)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectB->id}"
        );

        $response->assertStatus(403);
    }

    /**
     * 3. Estudiante A NO puede consultar EnrollmentSubject de otra institución (cross-tenant) -> 403 Forbidden
     */
    public function test_student_forbidden_from_viewing_enrollment_subject_cross_tenant(): void
    {
        $response = $this->actingAs($this->studentUserA)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectC->id}"
        );

        $response->assertStatus(403);
    }

    // =========================================================================
    // CASOS ACUDIENTE (4 - 6)
    // =========================================================================

    /**
     * 4. Acudiente A puede consultar legítimamente el EnrollmentSubject de su estudiante vinculado -> 200 OK
     */
    public function test_guardian_can_view_linked_student_enrollment_subject(): void
    {
        $response = $this->actingAs($this->guardianUserA)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectA->id}"
        );

        $response->assertStatus(200);
        $this->assertEquals($this->enrollmentSubjectA->id, $response->json('data.id'));
        $this->assertEquals($this->studentA->id, $response->json('data.enrollment.student.id'));
    }

    /**
     * 5. Acudiente A NO puede consultar EnrollmentSubject de estudiante no vinculado -> 403 Forbidden
     */
    public function test_guardian_forbidden_from_viewing_unlinked_student_enrollment_subject(): void
    {
        $response = $this->actingAs($this->guardianUserA)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectB->id}"
        );

        $response->assertStatus(403);
    }

    /**
     * 6. Acudiente A NO puede consultar EnrollmentSubject de otra institución -> 403 Forbidden
     */
    public function test_guardian_forbidden_from_viewing_enrollment_subject_cross_tenant(): void
    {
        $response = $this->actingAs($this->guardianUserA)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectC->id}"
        );

        $response->assertStatus(403);
    }

    // =========================================================================
    // CASOS ADMINISTRADOR (7 - 8)
    // =========================================================================

    /**
     * 7. Administrador puede consultar cualquier EnrollmentSubject de su institución -> 200 OK
     */
    public function test_admin_can_view_enrollment_subject_in_own_institution(): void
    {
        $response = $this->actingAs($this->adminUserA)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectA->id}"
        );

        $response->assertStatus(200);
        $this->assertEquals($this->enrollmentSubjectA->id, $response->json('data.id'));

        $responseB = $this->actingAs($this->adminUserA)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectB->id}"
        );
        $responseB->assertStatus(200);
        $this->assertEquals($this->enrollmentSubjectB->id, $responseB->json('data.id'));
    }

    /**
     * 8. Administrador NO puede consultar EnrollmentSubject de otra institución -> 403 Forbidden
     */
    public function test_admin_forbidden_from_viewing_enrollment_subject_cross_tenant(): void
    {
        $response = $this->actingAs($this->adminUserA)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectC->id}"
        );

        $response->assertStatus(403);
    }

    // =========================================================================
    // CASOS DOCENTE (9 - 11)
    // =========================================================================

    /**
     * 9. Docente con asignación académica en la sección puede consultar el EnrollmentSubject -> 200 OK
     */
    public function test_teacher_with_assignment_can_view_enrollment_subject_in_section(): void
    {
        $response = $this->actingAs($this->teacherUserWithAssignment)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectA->id}"
        );

        $response->assertStatus(200);
        $this->assertEquals($this->enrollmentSubjectA->id, $response->json('data.id'));
    }

    /**
     * 10. Docente sin asignación académica en la sección NO puede consultar el EnrollmentSubject -> 403 Forbidden
     */
    public function test_teacher_without_assignment_forbidden_from_viewing_enrollment_subject(): void
    {
        $response = $this->actingAs($this->teacherUserWithoutAssignment)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectA->id}"
        );

        $response->assertStatus(403);
    }

    /**
     * 11. Docente NO puede consultar EnrollmentSubject de otra institución -> 403 Forbidden
     */
    public function test_teacher_forbidden_from_viewing_enrollment_subject_cross_tenant(): void
    {
        $response = $this->actingAs($this->teacherUserWithAssignment)->getJson(
            "/api/enrollment-subjects/{$this->enrollmentSubjectC->id}"
        );

        $response->assertStatus(403);
    }
}
