<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Section;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\AcademicAssignment;
use App\Models\Teacher;
use App\Models\Period;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Models\PeriodResult;
use App\Models\FinalSubjectResult;
use App\Models\FinalResult;
use App\Models\Recovery;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RecoveryObserverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    /**
     * H-RES-01: Al actualizar un Recovery directamente vía Eloquent,
     * RecoveryObserver debe invalidar FinalSubjectResult y FinalResult
     * del estudiante afectado, sin tocar los de otros estudiantes.
     */
    public function test_updating_recovery_invalidates_final_subject_result_and_final_result_for_student(): void
    {
        // 1. Configuración del entorno académico
        $institution = Institution::create(['name' => 'Colegio Test', 'is_active' => true]);

        $gradingSystem = \App\Models\GradingSystem::create([
            'institution_id' => $institution->id,
            'name'           => 'Tradicional',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 2,
            'is_active'      => true,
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
            'status'           => 'CLOSED',
            'is_active'        => true,
        ]);

        $course = Course::create([
            'institution_id' => $institution->id,
            'name'           => 'Grado 10',
            'level'          => 10,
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

        $area = \App\Models\Area::create([
            'institution_id' => $institution->id,
            'name'           => 'Ciencias Exactas',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $institution->id,
            'area_id'        => $area->id,
            'code'           => 'MAT-10',
            'name'           => 'Matemáticas',
            'is_active'      => true,
        ]);

        $courseSubject = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $teacherUser = User::factory()->create(['institution_id' => $institution->id]);
        $teacher = Teacher::create([
            'institution_id' => $institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => '99999999',
            'is_active'      => true,
        ]);

        $assignment = AcademicAssignment::create([
            'institution_id'    => $institution->id,
            'teacher_id'        => $teacher->id,
            'course_subject_id' => $courseSubject->id,
            'academic_year_id'  => $academicYear->id,
            'section_id'        => $section->id,
            'is_active'         => true,
        ]);

        // Estudiante A
        $userA = User::factory()->create(['institution_id' => $institution->id]);
        $studentA = Student::create([
            'institution_id' => $institution->id,
            'user_id'        => $userA->id,
            'document'       => '10000001',
            'is_active'      => true,
        ]);
        $enrollmentA = Enrollment::create([
            'institution_id'   => $institution->id,
            'student_id'       => $studentA->id,
            'section_id'       => $section->id,
            'academic_year_id' => $academicYear->id,
            'enrollment_date'  => '2026-01-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // Estudiante B (control)
        $userB = User::factory()->create(['institution_id' => $institution->id]);
        $studentB = Student::create([
            'institution_id' => $institution->id,
            'user_id'        => $userB->id,
            'document'       => '10000002',
            'is_active'      => true,
        ]);
        $enrollmentB = Enrollment::create([
            'institution_id'   => $institution->id,
            'student_id'       => $studentB->id,
            'section_id'       => $section->id,
            'academic_year_id' => $academicYear->id,
            'enrollment_date'  => '2026-01-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 2. Resultados académicos de Estudiante A
        $periodResultA = PeriodResult::create([
            'institution_id'    => $institution->id,
            'enrollment_id'     => $enrollmentA->id,
            'period_id'         => $period->id,
            'course_subject_id' => $courseSubject->id,
            'subject_average'   => 2.0,
            'approval_status'   => 'FAILED',
        ]);

        $finalSubjectResultA = FinalSubjectResult::create([
            'institution_id'    => $institution->id,
            'enrollment_id'     => $enrollmentA->id,
            'course_subject_id' => $courseSubject->id,
            'final_average'     => 2.0,
            'approval_status'   => 'FAILED',
        ]);

        $finalResultA = FinalResult::create([
            'institution_id' => $institution->id,
            'enrollment_id'  => $enrollmentA->id,
            'final_average'  => 2.0,
            'final_status'   => 'REPROBADO',
        ]);

        $recoveryA = Recovery::create([
            'institution_id' => $institution->id,
            'enrollment_id'  => $enrollmentA->id,
            'assignment_id'  => $assignment->id,
            'period_id'      => $period->id,
            'teacher_id'     => $teacher->id,
            'previous_score' => 2.0,
            'recovery_score' => 3.5,
            'final_score'    => 3.0,
            'status'         => 'COMPLETED',
        ]);

        // 3. Resultados académicos de Estudiante B (control)
        $periodResultB = PeriodResult::create([
            'institution_id'    => $institution->id,
            'enrollment_id'     => $enrollmentB->id,
            'period_id'         => $period->id,
            'course_subject_id' => $courseSubject->id,
            'subject_average'   => 2.5,
            'approval_status'   => 'FAILED',
        ]);

        $finalSubjectResultB = FinalSubjectResult::create([
            'institution_id'    => $institution->id,
            'enrollment_id'     => $enrollmentB->id,
            'course_subject_id' => $courseSubject->id,
            'final_average'     => 2.5,
            'approval_status'   => 'FAILED',
        ]);

        $finalResultB = FinalResult::create([
            'institution_id' => $institution->id,
            'enrollment_id'  => $enrollmentB->id,
            'final_average'  => 2.5,
            'final_status'   => 'REPROBADO',
        ]);

        $recoveryB = Recovery::create([
            'institution_id' => $institution->id,
            'enrollment_id'  => $enrollmentB->id,
            'assignment_id'  => $assignment->id,
            'period_id'      => $period->id,
            'teacher_id'     => $teacher->id,
            'previous_score' => 2.5,
            'recovery_score' => 3.5,
            'final_score'    => 3.0,
            'status'         => 'COMPLETED',
        ]);

        // Verificar estado inicial en BD
        $this->assertDatabaseHas('final_subject_results', ['id' => $finalSubjectResultA->id]);
        $this->assertDatabaseHas('final_results', ['id' => $finalResultA->id]);
        $this->assertDatabaseHas('final_subject_results', ['id' => $finalSubjectResultB->id]);
        $this->assertDatabaseHas('final_results', ['id' => $finalResultB->id]);

        // 4. ACT: Actualizar Recovery de Estudiante A DIRECTAMENTE vía Eloquent (sin pasar por RecoveryService)
        $recoveryA->update([
            'recovery_score' => 4.0,
            'final_score'    => 3.5,
        ]);

        // 5. ASSERT: RecoveryObserver debió invalidar FinalSubjectResult y FinalResult del Estudiante A
        $this->assertDatabaseMissing('final_subject_results', [
            'id' => $finalSubjectResultA->id,
        ]);
        $this->assertDatabaseMissing('final_results', [
            'id' => $finalResultA->id,
        ]);

        // 6. ASSERT: Los resultados del Estudiante B deben permanecer intactos
        $this->assertDatabaseHas('final_subject_results', [
            'id' => $finalSubjectResultB->id,
        ]);
        $this->assertDatabaseHas('final_results', [
            'id' => $finalResultB->id,
        ]);
    }
}
