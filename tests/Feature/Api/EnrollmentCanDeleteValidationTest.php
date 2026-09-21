<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Area;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Recovery;
use App\Models\ReportCard;
use App\Models\ReportObservation;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentCanDeleteValidationTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private User $admin;
    private User $teacherUser;
    private AcademicYear $academicYear;
    private Period $period;
    private Course $course;
    private Section $section;
    private CourseSubject $courseSubject;
    private AcademicAssignment $assignment;
    private GradingScale $scale;
    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        $this->institution = Institution::create(['name' => 'Institucion H-MAT-08', 'is_active' => true]);

        $this->admin = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Admin',
            'last_name'      => 'HMAT08',
            'email'          => 'admin.hmat08@test.com',
            'username'       => 'admin_hmat08',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->admin->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        $this->teacherUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Docente',
            'last_name'      => 'HMAT08',
            'email'          => 'docente.hmat08@test.com',
            'username'       => 'docente_hmat08',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->teacherUser->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);

        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->teacherUser->id,
            'document'       => 'DOC-TEACH-08',
            'is_active'      => true,
        ]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema HMAT08',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->scale = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'Aprobado',
            'abbreviation'      => 'APR',
            'min_score'         => 3.0,
            'max_score'         => 5.0,
            'numeric_equivalent'=> 4.0,
            'is_passing'        => true,
        ]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-11-30',
        ]);

        $this->period = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Periodo 1',
            'number'           => 1,
            'percentage'       => 25.0,
            'start_date'       => '2026-01-15',
            'end_date'         => '2026-03-31',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado Séptimo',
            'level'          => 7,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_id'        => $this->course->id,
            'name'             => '7-A',
            'capacity'         => 35,
            'is_active'        => true,
        ]);

        $area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Matemáticas',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Aritmética',
            'code'           => 'MAT-07',
            'is_active'      => true,
        ]);

        $this->courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        $this->assignment = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $this->courseSubject->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'is_active'        => true,
        ]);
    }

    private function createStudentWithEnrollment(string $doc): Enrollment
    {
        $user = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => $doc,
            'email'          => "estudiante.{$doc}@test.com",
            'username'       => "estudiante_{$doc}",
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $user->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $user->id,
            'document'       => $doc,
            'is_active'      => true,
        ]);

        return Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-20',
        ]);
    }

    /**
     * 1. Matrícula sin grades, attendances ni period_results
     * -> can_delete = true en index y show
     * -> DELETE 200 OK
     */
    public function test_enrollment_without_academic_data_has_can_delete_true_and_can_be_deleted(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-CLEAN-01');

        // En el listado (index con withCount)
        $listResponse = $this->actingAs($this->admin)->getJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments"
        );
        $listResponse->assertStatus(200);
        $item = collect($listResponse->json('data'))->firstWhere('id', $enrollment->id);
        $this->assertNotNull($item);
        $this->assertTrue($item['permissions']['can_delete']);

        // En el detalle (show)
        $showResponse = $this->actingAs($this->admin)->getJson("/api/enrollments/{$enrollment->id}");
        $showResponse->assertStatus(200);
        $this->assertTrue($showResponse->json('permissions.can_delete'));

        // Eliminación válida
        $deleteResponse = $this->actingAs($this->admin)->deleteJson("/api/enrollments/{$enrollment->id}");
        $deleteResponse->assertStatus(200);
        $this->assertDatabaseMissing('enrollments', ['id' => $enrollment->id]);
    }

    /**
     * 2. Matrícula con grades
     * -> can_delete = false
     * -> DELETE rechazada con 422
     */
    public function test_enrollment_with_grades_has_can_delete_false_and_delete_is_rejected(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-GRADE-01');

        $activity = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->period->id,
            'name'             => 'Examen 1',
            'type'             => 'EXAMEN',
            'percentage'       => 30,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enrollment->id,
            'activity_id'    => $activity->id,
            'value'          => 4.5,
            'graded_by'      => $this->teacherUser->id,
        ]);

        // En listado
        $listResponse = $this->actingAs($this->admin)->getJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments"
        );
        $item = collect($listResponse->json('data'))->firstWhere('id', $enrollment->id);
        $this->assertFalse($item['permissions']['can_delete']);

        // En show
        $showResponse = $this->actingAs($this->admin)->getJson("/api/enrollments/{$enrollment->id}");
        $this->assertFalse($showResponse->json('permissions.can_delete'));

        // Intento de eliminación -> 422
        $deleteResponse = $this->actingAs($this->admin)->deleteJson("/api/enrollments/{$enrollment->id}");
        $deleteResponse->assertStatus(422);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
    }

    /**
     * 3. Matrícula con attendance
     * -> can_delete = false
     * -> DELETE rechazada con 422
     */
    public function test_enrollment_with_attendance_has_can_delete_false_and_delete_is_rejected(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-ATTEND-01');

        Attendance::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enrollment->id,
            'assignment_id'  => $this->assignment->id,
            'period_id'      => $this->period->id,
            'date'           => '2026-02-10',
            'status'         => 'PRESENT',
            'recorded_by'    => $this->teacherUser->id,
        ]);

        // En listado
        $listResponse = $this->actingAs($this->admin)->getJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments"
        );
        $item = collect($listResponse->json('data'))->firstWhere('id', $enrollment->id);
        $this->assertFalse($item['permissions']['can_delete']);

        // En show
        $showResponse = $this->actingAs($this->admin)->getJson("/api/enrollments/{$enrollment->id}");
        $this->assertFalse($showResponse->json('permissions.can_delete'));

        // Intento de eliminación -> 422
        $deleteResponse = $this->actingAs($this->admin)->deleteJson("/api/enrollments/{$enrollment->id}");
        $deleteResponse->assertStatus(422);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
    }

    /**
     * 4. Matrícula con period_results pero sin grades ni attendance (H-MAT-08 principal)
     * -> can_delete = false en index y show
     * -> DELETE rechazada con 422
     */
    public function test_enrollment_with_period_results_only_has_can_delete_false_and_delete_is_rejected(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-PERIOD-01');

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollment->id,
            'period_id'         => $this->period->id,
            'course_subject_id' => $this->courseSubject->id,
            'grading_scale_id'  => $this->scale->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        // En listado (index con withCount periodResults)
        $listResponse = $this->actingAs($this->admin)->getJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments"
        );
        $item = collect($listResponse->json('data'))->firstWhere('id', $enrollment->id);
        $this->assertFalse($item['permissions']['can_delete'], 'can_delete must be false when periodResults exist');

        // En show (fallback hasAcademicData con periodResults()->exists())
        $showResponse = $this->actingAs($this->admin)->getJson("/api/enrollments/{$enrollment->id}");
        $this->assertFalse($showResponse->json('permissions.can_delete'), 'can_delete must be false in show when periodResults exist');

        // Intento de eliminación -> 422
        $deleteResponse = $this->actingAs($this->admin)->deleteJson("/api/enrollments/{$enrollment->id}");
        $deleteResponse->assertStatus(422);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
    }

    /**
     * 5. Matrícula con varios tipos de información académica
     * -> can_delete = false
     */
    public function test_enrollment_with_multiple_academic_records_has_can_delete_false(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-MULTI-01');

        Attendance::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enrollment->id,
            'assignment_id'  => $this->assignment->id,
            'period_id'      => $this->period->id,
            'date'           => '2026-02-12',
            'status'         => 'PRESENT',
            'recorded_by'    => $this->teacherUser->id,
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollment->id,
            'period_id'         => $this->period->id,
            'course_subject_id' => $this->courseSubject->id,
            'grading_scale_id'  => $this->scale->id,
            'subject_average'   => 3.8,
            'approval_status'   => 'APPROVED',
        ]);

        $showResponse = $this->actingAs($this->admin)->getJson("/api/enrollments/{$enrollment->id}");
        $this->assertFalse($showResponse->json('permissions.can_delete'));
    }

    /**
     * 6. Verificar que no cambie la autorización (no admin no puede eliminar -> 403)
     */
    public function test_non_admin_cannot_delete_enrollment(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-NOADMIN-01');

        $response = $this->actingAs($this->teacherUser)->deleteJson("/api/enrollments/{$enrollment->id}");
        $response->assertStatus(403);
    }

    /**
     * 7. Matrícula con FinalSubjectResult solamente (H-MAT-FINAL-01)
     * -> can_delete = false en index y show
     * -> DELETE rechazada con 422
     */
    public function test_enrollment_with_final_subject_result_only_has_can_delete_false_and_delete_is_rejected(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-FSUBJ-01');

        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollment->id,
            'course_subject_id' => $this->courseSubject->id,
            'grading_scale_id'  => $this->scale->id,
            'final_average'     => 4.2,
            'approval_status'   => 'APPROVED',
            'periods_failed'    => 0,
            'is_failed'         => false,
        ]);

        // En listado
        $listResponse = $this->actingAs($this->admin)->getJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments"
        );
        $item = collect($listResponse->json('data'))->firstWhere('id', $enrollment->id);
        $this->assertFalse($item['permissions']['can_delete'], 'can_delete debe ser false con FinalSubjectResult');

        // En show
        $showResponse = $this->actingAs($this->admin)->getJson("/api/enrollments/{$enrollment->id}");
        $this->assertFalse($showResponse->json('permissions.can_delete'), 'can_delete debe ser false en show con FinalSubjectResult');

        // Intento de eliminación -> 422
        $deleteResponse = $this->actingAs($this->admin)->deleteJson("/api/enrollments/{$enrollment->id}");
        $deleteResponse->assertStatus(422);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
        $this->assertDatabaseHas('final_subject_results', ['enrollment_id' => $enrollment->id]);
    }

    /**
     * 8. Matrícula con FinalResult solamente (H-MAT-FINAL-01)
     * -> can_delete = false en index y show
     * -> DELETE rechazada con 422
     */
    public function test_enrollment_with_final_result_only_has_can_delete_false_and_delete_is_rejected(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-FRES-01');

        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $enrollment->id,
            'grading_scale_id' => $this->scale->id,
            'final_average'    => 4.5,
            'final_status'     => 'APPROVED',
            'is_promoted'      => true,
            'failed_subjects'  => 0,
        ]);

        // En listado
        $listResponse = $this->actingAs($this->admin)->getJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments"
        );
        $item = collect($listResponse->json('data'))->firstWhere('id', $enrollment->id);
        $this->assertFalse($item['permissions']['can_delete'], 'can_delete debe ser false con FinalResult');

        // En show
        $showResponse = $this->actingAs($this->admin)->getJson("/api/enrollments/{$enrollment->id}");
        $this->assertFalse($showResponse->json('permissions.can_delete'), 'can_delete debe ser false en show con FinalResult');

        // Intento de eliminación -> 422
        $deleteResponse = $this->actingAs($this->admin)->deleteJson("/api/enrollments/{$enrollment->id}");
        $deleteResponse->assertStatus(422);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
        $this->assertDatabaseHas('final_results', ['enrollment_id' => $enrollment->id]);
    }

    /**
     * 9. Matrícula con ReportCard solamente (H-MAT-FINAL-01)
     * -> can_delete = false en index y show
     * -> DELETE rechazada con 422
     */
    public function test_enrollment_with_report_card_only_has_can_delete_false_and_delete_is_rejected(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-RCARD-01');

        ReportCard::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enrollment->id,
            'period_id'      => $this->period->id,
            'generated_by'   => $this->admin->id,
            'report_path'    => 'reports/test.pdf',
            'report_type'    => 'PERIOD',
        ]);

        // En listado
        $listResponse = $this->actingAs($this->admin)->getJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments"
        );
        $item = collect($listResponse->json('data'))->firstWhere('id', $enrollment->id);
        $this->assertFalse($item['permissions']['can_delete'], 'can_delete debe ser false con ReportCard');

        // En show
        $showResponse = $this->actingAs($this->admin)->getJson("/api/enrollments/{$enrollment->id}");
        $this->assertFalse($showResponse->json('permissions.can_delete'), 'can_delete debe ser false en show con ReportCard');

        // Intento de eliminación -> 422
        $deleteResponse = $this->actingAs($this->admin)->deleteJson("/api/enrollments/{$enrollment->id}");
        $deleteResponse->assertStatus(422);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
        $this->assertDatabaseHas('report_cards', ['enrollment_id' => $enrollment->id]);
    }

    /**
     * 10. Matrícula con Recovery solamente (H-MAT-FINAL-01)
     * -> can_delete = false en index y show
     * -> DELETE rechazada con 422
     */
    public function test_enrollment_with_recovery_only_has_can_delete_false_and_delete_is_rejected(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-RECOV-01');

        Recovery::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enrollment->id,
            'assignment_id'  => $this->assignment->id,
            'period_id'      => $this->period->id,
            'teacher_id'     => $this->teacher->id,
            'status'         => 'PENDING',
        ]);

        // En listado
        $listResponse = $this->actingAs($this->admin)->getJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments"
        );
        $item = collect($listResponse->json('data'))->firstWhere('id', $enrollment->id);
        $this->assertFalse($item['permissions']['can_delete'], 'can_delete debe ser false con Recovery');

        // En show
        $showResponse = $this->actingAs($this->admin)->getJson("/api/enrollments/{$enrollment->id}");
        $this->assertFalse($showResponse->json('permissions.can_delete'), 'can_delete debe ser false en show con Recovery');

        // Intento de eliminación -> 422
        $deleteResponse = $this->actingAs($this->admin)->deleteJson("/api/enrollments/{$enrollment->id}");
        $deleteResponse->assertStatus(422);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
        $this->assertDatabaseHas('recoveries', ['enrollment_id' => $enrollment->id]);
    }

    /**
     * 11. Matrícula con ReportObservation solamente (H-MAT-FINAL-01)
     * -> can_delete = false en index y show
     * -> DELETE rechazada con 422
     */
    public function test_enrollment_with_report_observation_only_has_can_delete_false_and_delete_is_rejected(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-OBS-01');

        ReportObservation::create([
            'enrollment_id'     => $enrollment->id,
            'period_id'         => $this->period->id,
            'teacher_id'        => $this->teacher->id,
            'course_subject_id' => $this->courseSubject->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Observación disciplinaria y académica de prueba.',
        ]);

        // En listado
        $listResponse = $this->actingAs($this->admin)->getJson(
            "/api/academic-years/{$this->academicYear->id}/enrollments"
        );
        $item = collect($listResponse->json('data'))->firstWhere('id', $enrollment->id);
        $this->assertFalse($item['permissions']['can_delete'], 'can_delete debe ser false con ReportObservation');

        // En show
        $showResponse = $this->actingAs($this->admin)->getJson("/api/enrollments/{$enrollment->id}");
        $this->assertFalse($showResponse->json('permissions.can_delete'), 'can_delete debe ser false en show con ReportObservation');

        // Intento de eliminación -> 422
        $deleteResponse = $this->actingAs($this->admin)->deleteJson("/api/enrollments/{$enrollment->id}");
        $deleteResponse->assertStatus(422);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
        $this->assertDatabaseHas('report_observations', ['enrollment_id' => $enrollment->id]);
    }

    /**
     * 12. Multitenancy: Una institución no puede eliminar la matrícula de otra institución
     */
    public function test_cross_institution_cannot_delete_enrollment(): void
    {
        $institutionB = Institution::create(['name' => 'Institución B', 'is_active' => true]);
        $adminB = User::create([
            'institution_id' => $institutionB->id,
            'first_name'     => 'AdminB',
            'last_name'      => 'Test',
            'email'          => 'admin.b@test.com',
            'username'       => 'admin_b',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $adminB->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        $enrollmentA = $this->createStudentWithEnrollment('DOC-INSTA-01');

        // Admin B intenta eliminar matrícula de Institución A -> 404 (aislamiento multitenant)
        $response = $this->actingAs($adminB)->deleteJson("/api/enrollments/{$enrollmentA->id}");
        $response->assertNotFound();

        $this->assertDatabaseHas('enrollments', ['id' => $enrollmentA->id]);
    }

    /**
     * 13. Retiro: withdraw cambia a WITHDRAWN y preserva todo el historial académico y documental intacto
     */
    public function test_withdrawn_enrollment_preserves_all_academic_and_document_history(): void
    {
        $enrollment = $this->createStudentWithEnrollment('DOC-WITHDRAW-HIST');

        // Crear historial variado
        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $enrollment->id,
            'grading_scale_id' => $this->scale->id,
            'final_average'    => 4.0,
            'final_status'     => 'APPROVED',
            'is_promoted'      => true,
            'failed_subjects'  => 0,
        ]);

        ReportCard::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enrollment->id,
            'period_id'      => $this->period->id,
            'generated_by'   => $this->admin->id,
            'report_path'    => 'reports/test-withdraw.pdf',
            'report_type'    => 'PERIOD',
        ]);

        $withdrawResponse = $this->actingAs($this->admin)->postJson(
            "/api/enrollments/{$enrollment->id}/withdraw"
        );
        $withdrawResponse->assertStatus(200);

        $fresh = $enrollment->fresh();
        $this->assertEquals('WITHDRAWN', $fresh->status);
        $this->assertFalse((bool) $fresh->is_active);

        // Todo el historial debe permanecer intacto en la BD
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'status' => 'WITHDRAWN']);
        $this->assertDatabaseHas('final_results', ['enrollment_id' => $enrollment->id]);
        $this->assertDatabaseHas('report_cards', ['enrollment_id' => $enrollment->id]);
    }
}
