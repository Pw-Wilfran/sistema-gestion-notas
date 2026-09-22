<?php

namespace Tests\Feature\Api;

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
use App\Models\GradingScale;
use App\Models\PeriodResult;
use App\Enums\AttendanceStatus;
use App\Enums\ReportType;
use App\Services\ReportDataBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HBol02AttendanceCountReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected AcademicYear $academicYear;
    protected Period $period;
    protected AcademicAssignment $assignment;
    protected Enrollment $enrollment;
    protected CourseSubject $courseSubject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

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

        GradingScale::create([
            'institution_id' => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'Básico',
            'min_score' => 3.0,
            'max_score' => 3.9,
            'order' => 3,
            'is_passing' => true,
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

        $this->period = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Primer Período',
            'number'           => 1,
            'percentage'       => 25,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-04-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Noveno',
            'level'          => 9,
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

        $this->courseSubject = CourseSubject::create([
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

        $teacherUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Profesor',
            'last_name'      => 'García',
            'email'          => 'profesor.garcia@sanmateo.edu.co',
            'is_active'      => true,
        ]);
        $teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => '11223344',
            'is_active'      => true,
        ]);

        $this->assignment = AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'teacher_id'        => $teacher->id,
            'course_subject_id' => $this->courseSubject->id,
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
            'course_subject_id' => $this->courseSubject->id,
            'is_active'         => true,
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period->id,
            'course_subject_id' => $this->courseSubject->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);
    }

    /**
     * Prueba de reproducción:
     * El estudiante tiene 3 asistencias marcadas como PRESENT y 0 como ABSENT.
     * En el boletín, el DTO y la vista deberían reportar 0 faltas.
     * Sin embargo, debido a H-BOL-02, actualmente ReportDataBuilder cuenta todos los
     * registros sin filtrar por status, produciendo absences = 3.
     */
    public function test_reproduce_present_attendances_counted_as_absences(): void
    {
        // Crear 3 registros con status PRESENT
        for ($i = 1; $i <= 3; $i++) {
            Attendance::create([
                'institution_id' => $this->institution->id,
                'enrollment_id'  => $this->enrollment->id,
                'assignment_id'  => $this->assignment->id,
                'period_id'      => $this->period->id,
                'date'           => "2026-02-0{$i}",
                'status'         => AttendanceStatus::PRESENT,
            ]);
        }

        $builder = app(ReportDataBuilder::class);
        $reportData = $builder->buildReportData($this->enrollment, $this->period, ReportType::PERIOD);

        $subjectRow = $reportData->subjects->first();

        // Valores observables en el DTO
        $actualAbsences = $subjectRow->absences;
        
        // Renderizar la vista Blade del boletín
        $html = view('reports.report-card', ['data' => $reportData])->render();

        dump([
            'test' => 'test_reproduce_present_attendances_counted_as_absences',
            'real_present_count' => 3,
            'real_absent_count' => 0,
            'subject_row_absences_in_dto' => $actualAbsences,
            'html_contains_td_tc_3' => str_contains($html, '<td class="tc">3</td>'),
            'html_contains_td_tc_0' => str_contains($html, '<td class="tc">0</td>'),
        ]);

        // Esta aserción demuestra el bug:
        // El resultado esperado es 0 inasistencias (faltas = 0),
        // pero el resultado actual obtenido del sistema es 3.
        $this->assertEquals(0, $actualAbsences, "H-BOL-02 CONFIRMADO: Se esperaban 0 faltas (hubo 3 PRESENT y 0 ABSENT), pero el sistema calculó absences = {$actualAbsences}.");
    }

    /**
     * Prueba de reproducción adicional:
     * Estudiante con 3 PRESENT y 2 ABSENT (total 5 registros).
     * El resultado esperado es absences = 2.
     * El resultado actual del sistema es absences = 5.
     */
    public function test_reproduce_mixed_attendances_counts_all_records(): void
    {
        // 3 PRESENT
        for ($i = 1; $i <= 3; $i++) {
            Attendance::create([
                'institution_id' => $this->institution->id,
                'enrollment_id'  => $this->enrollment->id,
                'assignment_id'  => $this->assignment->id,
                'period_id'      => $this->period->id,
                'date'           => "2026-02-0{$i}",
                'status'         => AttendanceStatus::PRESENT,
            ]);
        }

        // 2 ABSENT
        for ($i = 4; $i <= 5; $i++) {
            Attendance::create([
                'institution_id' => $this->institution->id,
                'enrollment_id'  => $this->enrollment->id,
                'assignment_id'  => $this->assignment->id,
                'period_id'      => $this->period->id,
                'date'           => "2026-02-0{$i}",
                'status'         => AttendanceStatus::ABSENT,
            ]);
        }

        $builder = app(ReportDataBuilder::class);
        $reportData = $builder->buildReportData($this->enrollment, $this->period, ReportType::PERIOD);

        $subjectRow = $reportData->subjects->first();
        $actualAbsences = $subjectRow->absences;

        dump([
            'test' => 'test_reproduce_mixed_attendances_counts_all_records',
            'real_present_count' => 3,
            'real_absent_count' => 2,
            'total_records' => 5,
            'subject_row_absences_in_dto' => $actualAbsences,
        ]);

        $this->assertEquals(2, $actualAbsences, "H-BOL-02 CONFIRMADO: Se esperaban 2 faltas (3 PRESENT y 2 ABSENT), pero el sistema calculó absences = {$actualAbsences}.");
    }

    /**
     * Verifica que LATE y JUSTIFIED no se contabilicen como faltas.
     */
    public function test_late_and_justified_are_not_counted_as_absences(): void
    {
        // 2 LATE
        Attendance::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $this->enrollment->id,
            'assignment_id'  => $this->assignment->id,
            'period_id'      => $this->period->id,
            'date'           => '2026-02-10',
            'status'         => AttendanceStatus::LATE,
        ]);
        Attendance::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $this->enrollment->id,
            'assignment_id'  => $this->assignment->id,
            'period_id'      => $this->period->id,
            'date'           => '2026-02-11',
            'status'         => AttendanceStatus::LATE,
        ]);

        // 2 JUSTIFIED
        Attendance::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $this->enrollment->id,
            'assignment_id'  => $this->assignment->id,
            'period_id'      => $this->period->id,
            'date'           => '2026-02-12',
            'status'         => AttendanceStatus::JUSTIFIED,
        ]);
        Attendance::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $this->enrollment->id,
            'assignment_id'  => $this->assignment->id,
            'period_id'      => $this->period->id,
            'date'           => '2026-02-13',
            'status'         => AttendanceStatus::JUSTIFIED,
        ]);

        $builder = app(ReportDataBuilder::class);
        $reportData = $builder->buildReportData($this->enrollment, $this->period, ReportType::PERIOD);

        $subjectRow = $reportData->subjects->first();
        $this->assertEquals(0, $subjectRow->absences, "Ni LATE ni JUSTIFIED deben computarse como faltas.");
    }

    /**
     * Verifica que la ausencia total de registros produzca 0 faltas.
     */
    public function test_absence_of_attendance_records_produces_zero_absences(): void
    {
        $builder = app(ReportDataBuilder::class);
        $reportData = $builder->buildReportData($this->enrollment, $this->period, ReportType::PERIOD);

        $subjectRow = $reportData->subjects->first();
        $this->assertEquals(0, $subjectRow->absences, "La falta de registros de asistencia debe resultar en 0 faltas.");
    }
}
