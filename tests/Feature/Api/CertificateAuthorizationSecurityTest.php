<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\GradingSystem;
use App\Models\Guardian;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CertificateService;
use Barryvdh\DomPDF\PDF;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CertificateAuthorizationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $instA;
    protected Institution $instB;

    protected User $adminA;
    protected User $adminB;

    protected User $studentUserA1;
    protected Student $studentA1;
    protected Enrollment $enrollmentA1;

    protected User $studentUserA2;
    protected Student $studentA2;
    protected Enrollment $enrollmentA2;

    protected User $guardianUserA1;
    protected Guardian $guardianA1;

    protected User $guardianUserA2;
    protected Guardian $guardianA2;

    protected User $teacherUserAssigned;
    protected Teacher $teacherAssigned;

    protected User $teacherUserDirector;
    protected Teacher $teacherDirector;

    protected User $teacherUserUnassigned;
    protected Teacher $teacherUnassigned;

    protected Section $sectionA1;
    protected Section $sectionA2;

    protected Enrollment $enrollmentB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        // Mock CertificateService so tests are isolated and don't depend on DOMPDF/GD in CLI
        $mockPdf = Mockery::mock(PDF::class);
        $mockPdf->shouldReceive('stream')->andReturn(response('PDF_STREAM_CONTENT', 200, ['Content-Type' => 'application/pdf']));

        $mockService = Mockery::mock(CertificateService::class);
        $mockService->shouldReceive('generateEnrollmentCertificate')->andReturn($mockPdf);
        $mockService->shouldReceive('generateGradesCertificate')->andReturn($mockPdf);
        $this->app->instance(CertificateService::class, $mockService);

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        $roleTeacher = Role::where('name', 'DOCENTE')->first();
        $roleStudent = Role::where('name', 'ESTUDIANTE')->first();
        $roleGuardian = Role::where('name', 'ACUDIENTE')->first();

        // 1. Institución A
        $this->instA = Institution::create([
            'name' => 'Colegio A',
            'is_active' => true,
        ]);

        $this->adminA = User::create([
            'institution_id' => $this->instA->id,
            'first_name' => 'Admin',
            'last_name' => 'Colegio A',
            'email' => 'admin@colegioa.com',
            'username' => 'admin_a',
            'password_hash' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->adminA->roles()->attach($roleAdmin->id);

        $gradingSystemA = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name' => 'Escala A',
            'type' => 'QUANTITATIVE',
            'min_value' => 0.0,
            'max_value' => 5.0,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        $yearA = AcademicYear::create([
            'institution_id' => $this->instA->id,
            'grading_system_id' => $gradingSystemA->id,
            'year' => 2026,
            'status' => 'ACTIVE',
            'start_date' => '2026-01-15',
            'end_date' => '2026-11-30',
        ]);

        $courseA = Course::create([
            'institution_id' => $this->instA->id,
            'name' => 'Grado 10',
            'level' => 10,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active' => true,
        ]);

        // Docentes
        $this->teacherUserAssigned = User::create([
            'institution_id' => $this->instA->id,
            'first_name' => 'Docente',
            'last_name' => 'Asignado',
            'email' => 'docente.asignado@colegioa.com',
            'username' => 'docente_asignado',
            'password_hash' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->teacherUserAssigned->roles()->attach($roleTeacher->id);
        $this->teacherAssigned = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id' => $this->teacherUserAssigned->id,
            'document' => 'DOC-001',
            'is_active' => true,
        ]);

        $this->teacherUserDirector = User::create([
            'institution_id' => $this->instA->id,
            'first_name' => 'Docente',
            'last_name' => 'Director',
            'email' => 'docente.director@colegioa.com',
            'username' => 'docente_director',
            'password_hash' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->teacherUserDirector->roles()->attach($roleTeacher->id);
        $this->teacherDirector = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id' => $this->teacherUserDirector->id,
            'document' => 'DOC-002',
            'is_active' => true,
        ]);

        $this->teacherUserUnassigned = User::create([
            'institution_id' => $this->instA->id,
            'first_name' => 'Docente',
            'last_name' => 'SinAsignacion',
            'email' => 'docente.sinasig@colegioa.com',
            'username' => 'docente_sinasig',
            'password_hash' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->teacherUserUnassigned->roles()->attach($roleTeacher->id);
        $this->teacherUnassigned = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id' => $this->teacherUserUnassigned->id,
            'document' => 'DOC-003',
            'is_active' => true,
        ]);

        // Sección A1: dirigida por teacherDirector
        $this->sectionA1 = Section::create([
            'institution_id' => $this->instA->id,
            'academic_year_id' => $yearA->id,
            'course_id' => $courseA->id,
            'director_teacher_id' => $this->teacherDirector->id,
            'name' => '10-A',
            'capacity' => 30,
            'is_active' => true,
        ]);

        // Sección A2: sección separada sin asignaciones de teacherAssigned ni teacherDirector
        $this->sectionA2 = Section::create([
            'institution_id' => $this->instA->id,
            'academic_year_id' => $yearA->id,
            'course_id' => $courseA->id,
            'name' => '10-B',
            'capacity' => 30,
            'is_active' => true,
        ]);

        // Asignación académica de teacherAssigned en Section A1
        $area = \App\Models\Area::create([
            'institution_id' => $this->instA->id,
            'name' => 'Ciencias',
            'is_active' => true,
        ]);
        $subject = Subject::create([
            'institution_id' => $this->instA->id,
            'area_id' => $area->id,
            'code' => 'FIS',
            'name' => 'Física',
            'is_active' => true,
        ]);
        $courseSubject = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id' => $courseA->id,
            'subject_id' => $subject->id,
            'is_active' => true,
        ]);
        AcademicAssignment::create([
            'institution_id' => $this->instA->id,
            'academic_year_id' => $yearA->id,
            'section_id' => $this->sectionA1->id,
            'course_subject_id' => $courseSubject->id,
            'teacher_id' => $this->teacherAssigned->id,
            'is_active' => true,
        ]);

        // Estudiante A1 en Section A1
        $this->studentUserA1 = User::create([
            'institution_id' => $this->instA->id,
            'first_name' => 'Estudiante',
            'last_name' => 'Uno',
            'email' => 'estudiante1@colegioa.com',
            'username' => 'estudiante_1',
            'password_hash' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->studentUserA1->roles()->attach($roleStudent->id);
        $this->studentA1 = Student::create([
            'institution_id' => $this->instA->id,
            'user_id' => $this->studentUserA1->id,
            'document' => 'EST-001',
            'is_active' => true,
        ]);
        $this->enrollmentA1 = Enrollment::create([
            'institution_id' => $this->instA->id,
            'student_id' => $this->studentA1->id,
            'section_id' => $this->sectionA1->id,
            'academic_year_id' => $yearA->id,
            'status' => 'ACTIVE',
            'enrollment_date' => '2026-01-20',
            'is_active' => true,
        ]);

        // Estudiante A2 en Section A2
        $this->studentUserA2 = User::create([
            'institution_id' => $this->instA->id,
            'first_name' => 'Estudiante',
            'last_name' => 'Dos',
            'email' => 'estudiante2@colegioa.com',
            'username' => 'estudiante_2',
            'password_hash' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->studentUserA2->roles()->attach($roleStudent->id);
        $this->studentA2 = Student::create([
            'institution_id' => $this->instA->id,
            'user_id' => $this->studentUserA2->id,
            'document' => 'EST-002',
            'is_active' => true,
        ]);
        $this->enrollmentA2 = Enrollment::create([
            'institution_id' => $this->instA->id,
            'student_id' => $this->studentA2->id,
            'section_id' => $this->sectionA2->id,
            'academic_year_id' => $yearA->id,
            'status' => 'ACTIVE',
            'enrollment_date' => '2026-01-20',
            'is_active' => true,
        ]);

        // Acudiente A1 vinculado a Estudiante A1
        $this->guardianUserA1 = User::create([
            'institution_id' => $this->instA->id,
            'first_name' => 'Acudiente',
            'last_name' => 'Uno',
            'email' => 'acudiente1@colegioa.com',
            'username' => 'acudiente_1',
            'password_hash' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->guardianUserA1->roles()->attach($roleGuardian->id);
        $this->guardianA1 = Guardian::create([
            'institution_id' => $this->instA->id,
            'user_id' => $this->guardianUserA1->id,
            'document' => 'ACU-001',
            'is_active' => true,
        ]);
        $this->guardianA1->students()->attach($this->studentA1->id, ['is_primary' => true, 'is_active' => true]);

        // Acudiente A2 NO vinculado a Estudiante A1
        $this->guardianUserA2 = User::create([
            'institution_id' => $this->instA->id,
            'first_name' => 'Acudiente',
            'last_name' => 'Dos',
            'email' => 'acudiente2@colegioa.com',
            'username' => 'acudiente_2',
            'password_hash' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->guardianUserA2->roles()->attach($roleGuardian->id);
        $this->guardianA2 = Guardian::create([
            'institution_id' => $this->instA->id,
            'user_id' => $this->guardianUserA2->id,
            'document' => 'ACU-002',
            'is_active' => true,
        ]);
        $this->guardianA2->students()->attach($this->studentA2->id, ['is_primary' => true, 'is_active' => true]);

        // 2. Institución B
        $this->instB = Institution::create([
            'name' => 'Colegio B',
            'is_active' => true,
        ]);

        $this->adminB = User::create([
            'institution_id' => $this->instB->id,
            'first_name' => 'Admin',
            'last_name' => 'Colegio B',
            'email' => 'admin@colegiob.com',
            'username' => 'admin_b',
            'password_hash' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->adminB->roles()->attach($roleAdmin->id);

        $gradingSystemB = GradingSystem::create([
            'institution_id' => $this->instB->id,
            'name' => 'Escala B',
            'type' => 'QUANTITATIVE',
            'min_value' => 0.0,
            'max_value' => 5.0,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        $yearB = AcademicYear::create([
            'institution_id' => $this->instB->id,
            'grading_system_id' => $gradingSystemB->id,
            'year' => 2026,
            'status' => 'ACTIVE',
            'start_date' => '2026-01-15',
            'end_date' => '2026-11-30',
        ]);

        $courseB = Course::create([
            'institution_id' => $this->instB->id,
            'name' => 'Grado 10 B',
            'level' => 10,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active' => true,
        ]);

        $sectionB = Section::create([
            'institution_id' => $this->instB->id,
            'academic_year_id' => $yearB->id,
            'course_id' => $courseB->id,
            'name' => '10-A-B',
            'capacity' => 30,
            'is_active' => true,
        ]);

        $studentUserB = User::create([
            'institution_id' => $this->instB->id,
            'first_name' => 'Estudiante',
            'last_name' => 'Colegio B',
            'email' => 'estudianteb@colegiob.com',
            'username' => 'estudiante_b',
            'password_hash' => bcrypt('password'),
            'is_active' => true,
        ]);
        $studentUserB->roles()->attach($roleStudent->id);
        $studentB = Student::create([
            'institution_id' => $this->instB->id,
            'user_id' => $studentUserB->id,
            'document' => 'EST-B-001',
            'is_active' => true,
        ]);
        $this->enrollmentB = Enrollment::create([
            'institution_id' => $this->instB->id,
            'student_id' => $studentB->id,
            'section_id' => $sectionB->id,
            'academic_year_id' => $yearB->id,
            'status' => 'ACTIVE',
            'enrollment_date' => '2026-01-20',
            'is_active' => true,
        ]);
    }

    // =========================================================================
    //  1. ESTUDIANTE
    // =========================================================================

    public function test_student_can_download_own_enrollment_certificate(): void
    {
        $response = $this->actingAs($this->studentUserA1)
            ->get("/api/certificates/enrollment/{$this->enrollmentA1->id}");

        $response->assertStatus(200);
    }

    public function test_student_can_download_own_grades_certificate(): void
    {
        $response = $this->actingAs($this->studentUserA1)
            ->get("/api/certificates/grades/{$this->enrollmentA1->id}");

        $response->assertStatus(200);
    }

    public function test_student_cannot_download_other_student_enrollment_certificate_same_institution(): void
    {
        $response = $this->actingAs($this->studentUserA1)
            ->get("/api/certificates/enrollment/{$this->enrollmentA2->id}");

        $response->assertStatus(403);
    }

    public function test_student_cannot_download_other_student_grades_certificate_same_institution(): void
    {
        $response = $this->actingAs($this->studentUserA1)
            ->get("/api/certificates/grades/{$this->enrollmentA2->id}");

        $response->assertStatus(403);
    }

    public function test_student_cannot_download_enrollment_certificate_other_institution(): void
    {
        $response = $this->actingAs($this->studentUserA1)
            ->get("/api/certificates/enrollment/{$this->enrollmentB->id}");

        $response->assertStatus(404);
    }

    public function test_student_cannot_download_grades_certificate_other_institution(): void
    {
        $response = $this->actingAs($this->studentUserA1)
            ->get("/api/certificates/grades/{$this->enrollmentB->id}");

        $response->assertStatus(404);
    }

    // =========================================================================
    //  2. ACUDIENTE
    // =========================================================================

    public function test_guardian_can_download_linked_student_enrollment_certificate(): void
    {
        $response = $this->actingAs($this->guardianUserA1)
            ->get("/api/certificates/enrollment/{$this->enrollmentA1->id}");

        $response->assertStatus(200);
    }

    public function test_guardian_can_download_linked_student_grades_certificate(): void
    {
        $response = $this->actingAs($this->guardianUserA1)
            ->get("/api/certificates/grades/{$this->enrollmentA1->id}");

        $response->assertStatus(200);
    }

    public function test_guardian_cannot_download_unlinked_student_enrollment_certificate(): void
    {
        $response = $this->actingAs($this->guardianUserA2)
            ->get("/api/certificates/enrollment/{$this->enrollmentA1->id}");

        $response->assertStatus(403);
    }

    public function test_guardian_cannot_download_unlinked_student_grades_certificate(): void
    {
        $response = $this->actingAs($this->guardianUserA2)
            ->get("/api/certificates/grades/{$this->enrollmentA1->id}");

        $response->assertStatus(403);
    }

    public function test_guardian_cannot_download_certificate_other_institution(): void
    {
        $response = $this->actingAs($this->guardianUserA1)
            ->get("/api/certificates/enrollment/{$this->enrollmentB->id}");

        $response->assertStatus(404);
    }

    // =========================================================================
    //  3. DOCENTE CON ASIGNACIÓN ACADÉMICA
    // =========================================================================

    public function test_teacher_with_assignment_can_download_student_enrollment_certificate(): void
    {
        $response = $this->actingAs($this->teacherUserAssigned)
            ->get("/api/certificates/enrollment/{$this->enrollmentA1->id}");

        $response->assertStatus(200);
    }

    public function test_teacher_with_assignment_can_download_student_grades_certificate(): void
    {
        $response = $this->actingAs($this->teacherUserAssigned)
            ->get("/api/certificates/grades/{$this->enrollmentA1->id}");

        $response->assertStatus(200);
    }

    public function test_teacher_without_assignment_cannot_download_student_enrollment_certificate(): void
    {
        $response = $this->actingAs($this->teacherUserUnassigned)
            ->get("/api/certificates/enrollment/{$this->enrollmentA1->id}");

        $response->assertStatus(403);
    }

    public function test_teacher_without_assignment_cannot_download_student_grades_certificate(): void
    {
        $response = $this->actingAs($this->teacherUserUnassigned)
            ->get("/api/certificates/grades/{$this->enrollmentA1->id}");

        $response->assertStatus(403);
    }

    public function test_teacher_cannot_download_certificate_other_institution(): void
    {
        $response = $this->actingAs($this->teacherUserAssigned)
            ->get("/api/certificates/enrollment/{$this->enrollmentB->id}");

        $response->assertStatus(404);
    }

    // =========================================================================
    //  4. DOCENTE DIRECTOR DE GRUPO (Section::director_teacher_id)
    // =========================================================================

    public function test_section_director_teacher_can_download_student_enrollment_certificate(): void
    {
        // teacherDirector dirige sectionA1 donde está enrollmentA1, aunque no tenga asignación de materia en ella
        $response = $this->actingAs($this->teacherUserDirector)
            ->get("/api/certificates/enrollment/{$this->enrollmentA1->id}");

        $response->assertStatus(200);
    }

    public function test_section_director_teacher_can_download_student_grades_certificate(): void
    {
        $response = $this->actingAs($this->teacherUserDirector)
            ->get("/api/certificates/grades/{$this->enrollmentA1->id}");

        $response->assertStatus(200);
    }

    public function test_section_director_teacher_cannot_download_certificate_of_student_in_another_section(): void
    {
        // teacherDirector dirige sectionA1, pero enrollmentA2 pertenece a sectionA2
        $response = $this->actingAs($this->teacherUserDirector)
            ->get("/api/certificates/enrollment/{$this->enrollmentA2->id}");

        $response->assertStatus(403);
    }

    public function test_section_director_teacher_cannot_download_grades_certificate_of_student_in_another_section(): void
    {
        // teacherDirector dirige sectionA1, pero enrollmentA2 pertenece a sectionA2
        $response = $this->actingAs($this->teacherUserDirector)
            ->get("/api/certificates/grades/{$this->enrollmentA2->id}");

        $response->assertStatus(403);
    }

    // =========================================================================
    //  5. ADMINISTRADOR
    // =========================================================================

    public function test_admin_can_download_any_enrollment_certificate_same_institution(): void
    {
        $response = $this->actingAs($this->adminA)
            ->get("/api/certificates/enrollment/{$this->enrollmentA1->id}");

        $response->assertStatus(200);

        $response2 = $this->actingAs($this->adminA)
            ->get("/api/certificates/enrollment/{$this->enrollmentA2->id}");

        $response2->assertStatus(200);
    }

    public function test_admin_can_download_any_grades_certificate_same_institution(): void
    {
        $response = $this->actingAs($this->adminA)
            ->get("/api/certificates/grades/{$this->enrollmentA1->id}");

        $response->assertStatus(200);
    }

    public function test_admin_cannot_download_certificate_other_institution(): void
    {
        $response = $this->actingAs($this->adminA)
            ->get("/api/certificates/enrollment/{$this->enrollmentB->id}");

        $response->assertStatus(404);
    }

    // =========================================================================
    //  6. NO AUTENTICADO
    // =========================================================================

    public function test_unauthenticated_user_cannot_access_certificates(): void
    {
        $response1 = $this->getJson("/api/certificates/enrollment/{$this->enrollmentA1->id}");
        $response1->assertStatus(401);

        $response2 = $this->getJson("/api/certificates/grades/{$this->enrollmentA1->id}");
        $response2->assertStatus(401);
    }
}
