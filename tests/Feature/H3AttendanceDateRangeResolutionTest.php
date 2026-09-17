<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\User;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Course;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\Section;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\AcademicAssignment;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\Attendance;
use App\Models\GradingSystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class H3AttendanceDateRangeResolutionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected AcademicYear $academicYear;
    protected Period $period;
    protected User $teacherUser;
    protected Teacher $teacher;
    protected AcademicAssignment $assignment;
    protected Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        // Crear entorno académico base
        $this->institution = Institution::create([
            'name' => 'Colegio San Mateo',
            'is_active' => true,
        ]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Escala General',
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
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        // Período 1: 01 de Febrero a 30 de Junio de 2026
        $this->period = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Primer Período',
            'number'           => 1,
            'percentage'       => 50,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-06-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Noveno',
            'level'          => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Humanidades',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Lengua Castellana',
            'code'           => 'ESP-9',
            'is_active'      => true,
        ]);

        $courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
            'is_active'      => true,
        ]);

        $section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9A',
            'is_active'        => true,
        ]);

        $this->teacherUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Profesor',
            'last_name'      => 'García',
            'email'          => 'profesor.garcia@sanmateo.edu.co',
            'is_active'      => true,
        ]);
        DB::table('role_users')->insert([
            'role_id' => Role::where('name', 'DOCENTE')->first()->id,
            'user_id' => $this->teacherUser->id,
        ]);

        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->teacherUser->id,
            'document'       => '11223344',
            'is_active'      => true,
        ]);

        $this->assignment = AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'teacher_id'        => $this->teacher->id,
            'course_subject_id' => $courseSubject->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $section->id,
            'is_active'         => true,
        ]);

        $studentUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Prueba',
        ]);
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser->id,
            'document'       => 'DOC-STD-1',
            'is_active'      => true,
        ]);

        $this->enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        EnrollmentSubject::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $courseSubject->id,
            'is_active'         => true,
        ]);
    }

    /**
     * H3-1: AttendanceDayResource expone period con id, name, start_date, end_date y status.
     */
    public function test_attendance_form_resource_includes_period_date_range_and_status(): void
    {
        $response = $this->actingAs($this->teacherUser, 'sanctum')
            ->getJson("/api/assignments/{$this->assignment->id}/attendances/form?date=2026-03-10&period_id={$this->period->id}");

        $response->assertStatus(200);

        $periodData = $response->json('data.period') ?? $response->json('period');
        $this->assertNotNull($periodData);
        $this->assertEquals($this->period->id, $periodData['id']);
        $this->assertEquals('Primer Período', $periodData['name']);
        $this->assertEquals('2026-02-01', $periodData['start_date']);
        $this->assertEquals('2026-06-30', $periodData['end_date']);
        $this->assertEquals('ACTIVE', $periodData['status']);
    }

    /**
     * H3-2: Fecha dentro del rango permitido se registra correctamente.
     */
    public function test_attendance_registration_within_period_range_succeeds(): void
    {
        // 2026-03-10 es martes, día lectivo normal
        $response = $this->actingAs($this->teacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-03-10',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'PRESENT'],
                ],
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('attendances', [
            'assignment_id' => $this->assignment->id,
            'enrollment_id' => $this->enrollment->id,
            'date'          => '2026-03-10',
            'status'        => 'PRESENT',
        ]);
    }

    /**
     * H3-3: Fechas límite exactas (start_date y end_date) son permitidas si son días lectivos.
     */
    public function test_attendance_boundary_dates_are_allowed_if_academic_days(): void
    {
        // 2026-06-30 es martes (último día del período)
        $responseEnd = $this->actingAs($this->teacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-06-30',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'PRESENT'],
                ],
            ]);

        $responseEnd->assertStatus(200);
    }

    /**
     * H3-4: Fecha anterior a start_date es rechazada por el backend con 422.
     */
    public function test_attendance_date_before_start_date_is_rejected(): void
    {
        // 2026-01-20 es antes del 2026-02-01
        $response = $this->actingAs($this->teacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-01-20',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'PRESENT'],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }

    /**
     * H3-5: Fecha posterior a end_date es rechazada por el backend con 422.
     */
    public function test_attendance_date_after_end_date_is_rejected(): void
    {
        // 2026-07-15 es después del 2026-06-30
        $response = $this->actingAs($this->teacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-07-15',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'PRESENT'],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }

    /**
     * H3-6: Período CLOSED rechaza registro de asistencia con 422.
     */
    public function test_attendance_is_rejected_when_period_is_closed(): void
    {
        $this->period->update(['status' => 'CLOSED']);

        $response = $this->actingAs($this->teacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-03-10',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'PRESENT'],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['period']);
    }

    /**
     * H3-7: Aislamiento multitenant - Usuario de otra institución no puede acceder ni registrar.
     */
    public function test_multitenant_isolation_blocks_cross_institution_attendance(): void
    {
        $otherInstitution = Institution::create([
            'name' => 'Otro Colegio',
            'is_active' => true,
        ]);

        $otherTeacherUser = User::factory()->create([
            'institution_id' => $otherInstitution->id,
            'is_active'      => true,
        ]);
        DB::table('role_users')->insert([
            'role_id' => Role::where('name', 'DOCENTE')->first()->id,
            'user_id' => $otherTeacherUser->id,
        ]);

        // Consulta de form rechazada
        $responseGet = $this->actingAs($otherTeacherUser, 'sanctum')
            ->getJson("/api/assignments/{$this->assignment->id}/attendances/form?date=2026-03-10&period_id={$this->period->id}");
        $this->assertContains($responseGet->status(), [403, 404]);

        // Guardado masivo rechazado
        $responsePost = $this->actingAs($otherTeacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-03-10',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'PRESENT'],
                ],
            ]);
        $this->assertContains($responsePost->status(), [403, 404]);
    }
}
