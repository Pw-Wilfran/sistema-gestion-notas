<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\User;
use App\Models\Role;
use App\Models\Student;
use App\Models\Course;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\Section;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\PeriodResult;
use App\Models\FinalResult;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HCert02GradesCertificateReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected AcademicYear $academicYear;
    protected Period $period;
    protected Course $course;
    protected Section $section;
    protected Student $student;
    protected Enrollment $enrollment;
    protected CourseSubject $courseSubject;
    protected GradingSystem $gradingSystem;
    protected GradingScale $gradingScale;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name' => 'Institución Educativa Canoas',
            'city' => 'Santander de Quilichao',
            'district' => 'Resguardo Indígena de Canoas',
            'is_active' => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Escala General',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->gradingScale = GradingScale::create([
            'institution_id' => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name' => 'Superior',
            'min_score' => 4.6,
            'max_score' => 5.0,
            'order' => 1,
            'is_passing' => true,
        ]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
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

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado Noveno',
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
            'course_id'      => $this->course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9-1',
            'shift'            => 'MORNING',
            'is_active'        => true,
        ]);

        $studentUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Gómez',
            'username'       => 'carlos123',
        ]);
        $studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser->id,
            'document'       => '1061800111',
            'is_active'      => true,
        ]);

        $this->enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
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

        // Estudiante tiene excelentes notas en período 1
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period->id,
            'course_subject_id' => $this->courseSubject->id,
            'subject_average'   => 4.8,
            'approval_status'   => 'APPROVED',
        ]);
    }

    /**
     * Caso A:
     * finalResult = null (año activo o cerrado sin consolidar).
     * El certificado NO debe generarse.
     * Debe lanzar ValidationException con mensaje específico y devolver HTTP 422.
     */
    public function test_case_a_null_final_result_blocks_certificate_generation(): void
    {
        // 1. Verificar que finalResult es estrictamente null
        $this->assertNull($this->enrollment->finalResult);

        // 2. Verificar que la llamada directa al servicio lanza ValidationException
        $service = app(CertificateService::class);

        try {
            $service->generateGradesCertificate($this->enrollment);
            $this->fail('Se esperaba una ValidationException pero el certificado fue generado.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertEquals(
                'No se puede emitir el certificado de calificaciones finales porque el estudiante aún no cuenta con un resultado final consolidado.',
                $e->errors()['enrollment_id'][0]
            );
        }

        // 3. Verificar que el endpoint HTTP devuelve 422 Unprocessable Entity
        $this->actingAs($this->student->user);
        $response = $this->getJson("/api/certificates/grades/{$this->enrollment->id}");

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['enrollment_id']);
        $this->assertStringContainsString(
            'No se puede emitir el certificado de calificaciones finales porque el estudiante aún no cuenta con un resultado final consolidado.',
            $response->json('message')
        );
    }

    /**
     * Caso B:
     * finalResult existente con is_promoted = true y final_status = 'APPROVED'.
     * Comprobar que renderiza 'APROBÓ'.
     */
    public function test_case_b_existing_final_result_promoted_renders_aprobo(): void
    {
        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'grading_scale_id' => $this->gradingScale->id,
            'final_average'    => 4.8,
            'final_status'     => 'APPROVED',
            'is_promoted'      => true,
            'failed_subjects'  => 0,
        ]);

        $this->enrollment->refresh();
        $this->assertNotNull($this->enrollment->finalResult);
        $this->assertTrue($this->enrollment->finalResult->is_promoted);

        $this->enrollment->load([
            'student.user',
            'section.course',
            'academicYear.institution',
            'academicYear.gradingSystem.gradingScales',
            'finalSubjectResults.courseSubject.subject.area',
            'finalSubjectResults.gradingScale',
            'finalResult.gradingScale'
        ]);

        $data = [
            'enrollment'  => $this->enrollment,
            'student'     => $this->enrollment->student,
            'course'      => $this->enrollment->section->course,
            'section'     => $this->enrollment->section,
            'year'        => $this->enrollment->academicYear,
            'institution' => $this->institution,
            'logoBase64'  => null,
            'areas'       => [],
            'finalResult' => $this->enrollment->finalResult,
            'date'        => now(),
        ];

        $html = view('certificates.student-grades', $data)->render();

        $containsNoAprobo = str_contains($html, 'NO APROBÓ');
        $containsAprobo = str_contains($html, 'APROBÓ') && !str_contains($html, 'NO APROBÓ');

        dump([
            'case' => 'Caso B: finalResult con is_promoted = true',
            'is_promoted' => $this->enrollment->finalResult->is_promoted,
            'html_contains_NO_APROBO' => $containsNoAprobo,
            'html_contains_APROBO' => $containsAprobo,
        ]);

        $this->assertFalse($containsNoAprobo);
        $this->assertTrue(str_contains($html, 'APROBÓ'));
    }

    /**
     * Caso C:
     * finalResult existente con is_promoted = false y final_status = 'FAILED'.
     * Comprobar que renderiza 'NO APROBÓ'.
     */
    public function test_case_c_existing_final_result_not_promoted_renders_no_aprobo(): void
    {
        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'grading_scale_id' => $this->gradingScale->id,
            'final_average'    => 2.2,
            'final_status'     => 'FAILED',
            'is_promoted'      => false,
            'failed_subjects'  => 3,
        ]);

        $this->enrollment->refresh();
        $this->assertNotNull($this->enrollment->finalResult);
        $this->assertFalse($this->enrollment->finalResult->is_promoted);

        $this->enrollment->load([
            'student.user',
            'section.course',
            'academicYear.institution',
            'academicYear.gradingSystem.gradingScales',
            'finalSubjectResults.courseSubject.subject.area',
            'finalSubjectResults.gradingScale',
            'finalResult.gradingScale'
        ]);

        $data = [
            'enrollment'  => $this->enrollment,
            'student'     => $this->enrollment->student,
            'course'      => $this->enrollment->section->course,
            'section'     => $this->enrollment->section,
            'year'        => $this->enrollment->academicYear,
            'institution' => $this->institution,
            'logoBase64'  => null,
            'areas'       => [],
            'finalResult' => $this->enrollment->finalResult,
            'date'        => now(),
        ];

        $html = view('certificates.student-grades', $data)->render();

        $containsNoAprobo = str_contains($html, 'NO APROBÓ');

        dump([
            'case' => 'Caso C: finalResult con is_promoted = false',
            'is_promoted' => $this->enrollment->finalResult->is_promoted,
            'html_contains_NO_APROBO' => $containsNoAprobo,
        ]);

        $this->assertTrue($containsNoAprobo);
    }
}
