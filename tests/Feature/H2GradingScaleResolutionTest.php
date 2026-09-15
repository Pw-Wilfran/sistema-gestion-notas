<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\AcademicYear;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\Course;
use App\Models\Section;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\AcademicAssignment;
use App\Models\Teacher;
use App\Models\Period;
use App\Models\Activity;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Models\PeriodResult;
use App\Models\FinalSubjectResult;
use App\Services\ActivityGradebookService;
use App\Services\PeriodResultService;
use App\Services\FinalSubjectResultService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

class H2GradingScaleResolutionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function createEnv(float $min, float $max, float $passing, ?float $coursePassing = null): array
    {
        $institution = Institution::create(['name' => 'Colegio Test H2', 'is_active' => true]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $institution->id,
            'name'           => 'Sistema Escala',
            'type'           => 'QUANTITATIVE',
            'min_value'      => $min,
            'max_value'      => $max,
            'passing_score'  => $passing,
            'decimal_places' => 1,
            'is_active'      => true,
        ]);

        GradingScale::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'BAJO',
            'min_score'         => $min,
            'max_score'         => $passing - 0.01,
            'is_passing'        => false,
        ]);

        GradingScale::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'APROBADO',
            'min_score'         => $passing,
            'max_score'         => $max,
            'is_passing'        => true,
        ]);

        $academicYear = AcademicYear::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => '2026',
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-12-31',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $period = Period::create([
            'institution_id'   => $institution->id,
            'academic_year_id' => $academicYear->id,
            'name'             => 'Periodo 1',
            'number'           => 1,
            'percentage'       => 100,
            'start_date'       => '2026-01-01',
            'end_date'         => '2026-03-31',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $course = Course::create([
            'institution_id' => $institution->id,
            'name'           => 'Grado 10',
            'level'          => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $section = Section::create([
            'institution_id'   => $institution->id,
            'course_id'        => $course->id,
            'academic_year_id' => $academicYear->id,
            'name'             => '10-A',
            'is_active'        => true,
        ]);

        $area = Area::create([
            'institution_id' => $institution->id,
            'name'           => 'Matemáticas',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $institution->id,
            'area_id'        => $area->id,
            'name'           => 'Matemáticas',
            'code'           => 'MAT-10',
            'is_active'      => true,
        ]);

        $courseSubject = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
            'passing_score'  => $coursePassing,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $teacherUser = User::factory()->create(['institution_id' => $institution->id]);
        $teacherUser->roles()->attach(2); // DOCENTE

        $teacher = Teacher::create([
            'institution_id' => $institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => 'DOC-PROF-H2',
            'is_active'      => true,
        ]);

        $assignment = AcademicAssignment::create([
            'institution_id'    => $institution->id,
            'academic_year_id'  => $academicYear->id,
            'course_subject_id' => $courseSubject->id,
            'section_id'        => $section->id,
            'teacher_id'        => $teacher->id,
            'is_active'         => true,
        ]);

        $activity = Activity::create([
            'institution_id'   => $institution->id,
            'assignment_id'    => $assignment->id,
            'period_id'        => $period->id,
            'name'             => 'Examen Parcial',
            'type'             => 'INDIVIDUAL_TASK',
            'max_score'        => $max,
            'percentage'       => 100,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        $studentUser = User::factory()->create(['institution_id' => $institution->id]);
        $student = Student::create([
            'institution_id' => $institution->id,
            'user_id'        => $studentUser->id,
            'document'       => 'DOC-STU-H2-1',
            'student_code'   => 'STU-H2-1',
            'first_name'     => 'Estudiante',
            'last_name'      => 'Prueba',
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $institution->id,
            'student_id'       => $student->id,
            'course_id'        => $course->id,
            'section_id'       => $section->id,
            'academic_year_id' => $academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-01',
            'is_active'        => true,
        ]);

        return compact(
            'institution', 'gradingSystem', 'academicYear', 'period',
            'course', 'section', 'courseSubject', 'teacherUser',
            'assignment', 'activity', 'student', 'enrollment'
        );
    }

    public function test_case_a_scale_0_to_10_with_passing_5_9(): void
    {
        // Caso A: Escala 0-10 con passing 5.9.
        // CourseSubject tiene 3.00 residual, pero debe primar la escala institucional (5.9).
        $env = $this->createEnv(min: 0.0, max: 10.0, passing: 5.9, coursePassing: 3.0);

        $gradebookService = app(ActivityGradebookService::class);
        $gradebook = $gradebookService->getGradebook($env['activity']);

        // 1. Verificar configuración institucional en gradebook
        $this->assertEquals(0.0, $gradebook['grading_config']['min_value']);
        $this->assertEquals(10.0, $gradebook['grading_config']['max_value']);
        $this->assertEquals(5.9, $gradebook['grading_config']['passing_score']);

        // 2. Comprobar que 0.0 es válido
        $gradebookService->saveGradebook($env['activity'], [
            ['enrollment_id' => $env['enrollment']->id, 'value' => 0.0]
        ], $env['teacherUser']->id);
        $this->assertDatabaseHas('grades', ['value' => 0.0]);

        // 3. Comprobar que 10.0 es válido
        $gradebookService->saveGradebook($env['activity'], [
            ['enrollment_id' => $env['enrollment']->id, 'value' => 10.0]
        ], $env['teacherUser']->id);
        $this->assertDatabaseHas('grades', ['value' => 10.0]);

        // 4. Comprobar que 10.1 es RECHAZADO fuera de rango
        $rejected = false;
        try {
            $gradebookService->saveGradebook($env['activity'], [
                ['enrollment_id' => $env['enrollment']->id, 'value' => 10.1]
            ], $env['teacherUser']->id);
        } catch (ValidationException $e) {
            $rejected = true;
        }
        $this->assertTrue($rejected, '10.1 debe ser rechazado por exceder el max_value 10.0.');

        // 5. Comprobar 5.8 -> REPROBADO en PeriodResult
        $gradebookService->saveGradebook($env['activity'], [
            ['enrollment_id' => $env['enrollment']->id, 'value' => 5.8]
        ], $env['teacherUser']->id);

        $periodResult = PeriodResult::where('enrollment_id', $env['enrollment']->id)
            ->where('period_id', $env['period']->id)
            ->first();

        $this->assertEquals('FAILED', $periodResult->approval_status);
        $this->assertEquals(5.8, (float) $periodResult->subject_average);

        // 6. Comprobar 5.9 -> APROBADO en PeriodResult
        $gradebookService->saveGradebook($env['activity'], [
            ['enrollment_id' => $env['enrollment']->id, 'value' => 5.9]
        ], $env['teacherUser']->id);

        $periodResult = $periodResult->fresh();
        $this->assertEquals('APPROVED', $periodResult->approval_status);
        $this->assertEquals(5.9, (float) $periodResult->subject_average);

        // 7. Comprobar 6.0 -> APROBADO en PeriodResult
        $gradebookService->saveGradebook($env['activity'], [
            ['enrollment_id' => $env['enrollment']->id, 'value' => 6.0]
        ], $env['teacherUser']->id);

        $periodResult = $periodResult->fresh();
        $this->assertEquals('APPROVED', $periodResult->approval_status);
        $this->assertEquals(6.0, (float) $periodResult->subject_average);

        // 8. Probar FinalSubjectResultService con 5.8 vs 5.9
        $finalSubjectService = app(FinalSubjectResultService::class);
        $env['period']->update(['status' => 'CLOSED']);

        // Con 5.8
        $periodResult->update(['subject_average' => 5.8, 'approval_status' => 'FAILED']);
        $finalResult = $finalSubjectService->calculateForStudentAndSubject($env['enrollment']->id, $env['courseSubject']->id);
        $this->assertEquals('FAILED', $finalResult->approval_status);
        $this->assertTrue((bool) $finalResult->is_failed);

        // Con 5.9
        $periodResult->update(['subject_average' => 5.9, 'approval_status' => 'APPROVED']);
        $finalResult = $finalSubjectService->calculateForStudentAndSubject($env['enrollment']->id, $env['courseSubject']->id);
        $this->assertEquals('APPROVED', $finalResult->approval_status);
        $this->assertFalse((bool) $finalResult->is_failed);
    }

    public function test_case_b_scale_0_to_5_with_passing_3_0(): void
    {
        // Caso B: Escala Tradicional 0-5 con passing 3.0. CourseSubject hereda (null).
        $env = $this->createEnv(min: 0.0, max: 5.0, passing: 3.0, coursePassing: null);

        $gradebookService = app(ActivityGradebookService::class);
        $gradebook = $gradebookService->getGradebook($env['activity']);

        // 1. Configuración institucional
        $this->assertEquals(0.0, $gradebook['grading_config']['min_value']);
        $this->assertEquals(5.0, $gradebook['grading_config']['max_value']);
        $this->assertEquals(3.0, $gradebook['grading_config']['passing_score']);

        // 2. 0.0 es válido
        $gradebookService->saveGradebook($env['activity'], [
            ['enrollment_id' => $env['enrollment']->id, 'value' => 0.0]
        ], $env['teacherUser']->id);
        $this->assertDatabaseHas('grades', ['value' => 0.0]);

        // 3. 5.0 es válido y APPROVED
        $gradebookService->saveGradebook($env['activity'], [
            ['enrollment_id' => $env['enrollment']->id, 'value' => 5.0]
        ], $env['teacherUser']->id);
        $this->assertDatabaseHas('grades', ['value' => 5.0]);

        // 4. 5.1 rechazado fuera de rango
        $rejected = false;
        try {
            $gradebookService->saveGradebook($env['activity'], [
                ['enrollment_id' => $env['enrollment']->id, 'value' => 5.1]
            ], $env['teacherUser']->id);
        } catch (ValidationException $e) {
            $rejected = true;
        }
        $this->assertTrue($rejected, '5.1 debe ser rechazado por exceder el max_value 5.0.');

        // 5. 2.9 -> REPROBADO
        $gradebookService->saveGradebook($env['activity'], [
            ['enrollment_id' => $env['enrollment']->id, 'value' => 2.9]
        ], $env['teacherUser']->id);

        $periodResult = PeriodResult::where('enrollment_id', $env['enrollment']->id)
            ->where('period_id', $env['period']->id)
            ->first();

        $this->assertEquals('FAILED', $periodResult->approval_status);
        $this->assertEquals(2.9, (float) $periodResult->subject_average);

        // 6. 3.0 -> APROBADO
        $gradebookService->saveGradebook($env['activity'], [
            ['enrollment_id' => $env['enrollment']->id, 'value' => 3.0]
        ], $env['teacherUser']->id);

        $periodResult = $periodResult->fresh();
        $this->assertEquals('APPROVED', $periodResult->approval_status);
        $this->assertEquals(3.0, (float) $periodResult->subject_average);
    }
}
