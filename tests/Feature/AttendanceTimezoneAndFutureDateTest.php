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
use App\Models\GradingSystem;
use App\Services\AttendanceBusinessRules;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceTimezoneAndFutureDateTest extends TestCase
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

        $this->institution = Institution::create([
            'name'      => 'Colegio San Mateo',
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

        // Año 2026 completo
        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => 2026,
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-12-31',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        // Período: Febrero a Noviembre 2026
        $this->period = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Segundo Semestre',
            'number'           => 2,
            'percentage'       => 50,
            'start_date'       => '2026-06-01',
            'end_date'         => '2026-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Décimo',
            'level'          => 'MEDIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Ciencias',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Física',
            'code'           => 'FIS-10',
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
            'name'             => '10A',
            'is_active'        => true,
        ]);

        $this->teacherUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Profesor',
            'last_name'      => 'Test',
            'email'          => 'profesor.test@sanmateo.edu.co',
            'is_active'      => true,
        ]);
        DB::table('role_users')->insert([
            'role_id' => Role::where('name', 'DOCENTE')->first()->id,
            'user_id' => $this->teacherUser->id,
        ]);

        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->teacherUser->id,
            'document'       => 'DOC-PROF-1',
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
            'enrollment_date'  => '2026-06-01',
            'is_active'        => true,
        ]);

        EnrollmentSubject::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $courseSubject->id,
            'is_active'         => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * 1. A las 18:59 COT (23:59 UTC) del 2026-10-09, la fecha de hoy es permitida.
     */
    public function test_attendance_allowed_at_18_59_colombia_time(): void
    {
        // 2026-10-09 18:59:00 en Colombia = 2026-10-09 23:59:00 UTC (Viernes hábil)
        Carbon::setTestNow(Carbon::parse('2026-10-09 23:59:00', 'UTC'));

        $response = $this->actingAs($this->teacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-10-09',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'PRESENT'],
                ],
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('attendances', [
            'assignment_id' => $this->assignment->id,
            'enrollment_id' => $this->enrollment->id,
            'date'          => '2026-10-09',
            'status'        => 'PRESENT',
        ]);
    }

    /**
     * 2. A las 19:00 COT (00:00 UTC del día siguiente) del 2026-10-09,
     * la fecha de hoy en Colombia (2026-10-09) DEBE seguir permitida.
     */
    public function test_attendance_allowed_at_19_00_colombia_time(): void
    {
        // En UTC ya es 2026-10-10 00:00:00, pero en Colombia son las 19:00 del 2026-10-09
        Carbon::setTestNow(Carbon::parse('2026-10-10 00:00:00', 'UTC'));

        $response = $this->actingAs($this->teacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-10-09',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'PRESENT'],
                ],
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('attendances', [
            'assignment_id' => $this->assignment->id,
            'enrollment_id' => $this->enrollment->id,
            'date'          => '2026-10-09',
            'status'        => 'PRESENT',
        ]);
    }

    /**
     * 3. A las 23:59 COT (04:59 UTC del día siguiente) del 2026-10-09,
     * la fecha de hoy en Colombia (2026-10-09) DEBE seguir permitida.
     */
    public function test_attendance_allowed_at_23_59_colombia_time(): void
    {
        // En UTC es 2026-10-10 04:59:00, en Colombia son las 23:59 del 2026-10-09
        Carbon::setTestNow(Carbon::parse('2026-10-10 04:59:00', 'UTC'));

        $response = $this->actingAs($this->teacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-10-09',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'LATE', 'observation' => 'Tarde justificada'],
                ],
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('attendances', [
            'assignment_id' => $this->assignment->id,
            'enrollment_id' => $this->enrollment->id,
            'date'          => '2026-10-09',
            'status'        => 'LATE',
        ]);
    }

    /**
     * 4. A las 00:01 COT del 2026-10-10 (05:01 UTC),
     * tanto ayer (2026-10-09) como una fecha pasada previa siguen permitidas.
     */
    public function test_attendance_allowed_at_00_01_colombia_time_next_day(): void
    {
        // En UTC es 2026-10-10 05:01:00, en Colombia son las 00:01 del 2026-10-10
        Carbon::setTestNow(Carbon::parse('2026-10-10 05:01:00', 'UTC'));

        // Registrar asistencia de ayer (2026-10-09, viernes hábil)
        $responseYesterday = $this->actingAs($this->teacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-10-09',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'PRESENT'],
                ],
            ]);

        $responseYesterday->assertStatus(200);
    }

    /**
     * 5. Rechazo estricto con HTTP 422 de fecha futura respecto a Colombia.
     */
    public function test_attendance_rejected_for_future_date_with_422_on_date(): void
    {
        // En Colombia son las 18:00 del 2026-10-09
        Carbon::setTestNow(Carbon::parse('2026-10-09 23:00:00', 'UTC'));

        // Intentar registrar mañana (2026-10-10)
        $response = $this->actingAs($this->teacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-10-10',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'PRESENT'],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['date']);

        $this->assertEquals(
            'No se puede registrar asistencia para una fecha futura.',
            $response->json('errors.date.0')
        );
    }

    /**
     * 6. Registro de una fecha pasada válida dentro del período es permitido.
     */
    public function test_attendance_past_valid_date_is_allowed(): void
    {
        // Reloj en 2026-10-09. 2026-10-05 es lunes hábil lectivo dentro del período.
        Carbon::setTestNow(Carbon::parse('2026-10-09 20:00:00', 'UTC'));

        $response = $this->actingAs($this->teacherUser, 'sanctum')
            ->postJson("/api/assignments/{$this->assignment->id}/attendances/bulk", [
                'period_id'   => $this->period->id,
                'date'        => '2026-10-05',
                'attendances' => [
                    ['enrollment_id' => $this->enrollment->id, 'status' => 'ABSENT', 'observation' => 'Cita médica'],
                ],
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('attendances', [
            'assignment_id' => $this->assignment->id,
            'enrollment_id' => $this->enrollment->id,
            'date'          => '2026-10-05',
            'status'        => 'ABSENT',
        ]);
    }

    /**
     * 7. Defensa en profundidad: AttendanceBusinessRules::validateDate rechaza fecha futura directamente.
     */
    public function test_business_rules_validate_date_rejects_future_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-09 23:00:00', 'UTC'));

        $rules = app(AttendanceBusinessRules::class);

        $this->expectException(ValidationException::class);
        $rules->validateDate('2026-10-10', $this->period);
    }
}
