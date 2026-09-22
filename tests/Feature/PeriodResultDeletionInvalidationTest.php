<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\GradingSystem;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Course;
use App\Models\Section;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\AcademicAssignment;
use App\Models\Teacher;
use App\Models\Activity;
use App\Models\Student;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\PeriodResult;
use App\Models\FinalSubjectResult;
use App\Models\FinalResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PeriodResultDeletionInvalidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function createAcademicBase(): array
    {
        $institution = Institution::create(['name' => 'Colegio H-RES-05', 'is_active' => true]);

        $gradingSystem = GradingSystem::create([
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
            'status'           => 'ACTIVE',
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

        $area = Area::create([
            'institution_id' => $institution->id,
            'name'           => 'Ciencias Exactas',
            'is_active'      => true,
        ]);

        $subjectMath = Subject::create([
            'institution_id' => $institution->id,
            'area_id'        => $area->id,
            'code'           => 'MAT-10',
            'name'           => 'Matemáticas',
            'is_active'      => true,
        ]);

        $csMath = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $subjectMath->id,
            'weekly_hours'   => 4,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $teacherUser = User::factory()->create(['institution_id' => $institution->id]);
        $teacherUser->roles()->attach(2); // DOCENTE

        $teacher = Teacher::create([
            'institution_id' => $institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => '99887766',
            'is_active'      => true,
        ]);

        $assignmentMath = AcademicAssignment::create([
            'institution_id'    => $institution->id,
            'teacher_id'        => $teacher->id,
            'course_subject_id' => $csMath->id,
            'academic_year_id'  => $academicYear->id,
            'section_id'        => $section->id,
            'is_active'         => true,
        ]);

        return compact(
            'institution', 'gradingSystem', 'academicYear', 'period',
            'course', 'section', 'area', 'subjectMath', 'csMath',
            'teacherUser', 'teacher', 'assignmentMath'
        );
    }

    private function createStudentWithEnrollment(array $base, string $doc = '10000001'): array
    {
        $user = User::factory()->create(['institution_id' => $base['institution']->id]);
        $user->roles()->attach(3); // ESTUDIANTE

        $student = Student::create([
            'institution_id' => $base['institution']->id,
            'user_id'        => $user->id,
            'document'       => $doc,
            'is_active'      => true,
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $base['institution']->id,
            'student_id'       => $student->id,
            'section_id'       => $base['section']->id,
            'academic_year_id' => $base['academicYear']->id,
            'enrollment_date'  => '2026-01-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        return compact('user', 'student', 'enrollment');
    }

    /**
     * Test 1: Eliminación directa mediante $periodResult->delete().
     * Debe invalidar FinalSubjectResult y FinalResult dependientes.
     */
    public function test_1_deleting_period_result_directly_via_eloquent_invalidates_final_subject_result_and_final_result(): void
    {
        $base = $this->createAcademicBase();
        $student = $this->createStudentWithEnrollment($base, '10000001');

        $periodResult = PeriodResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $student['enrollment']->id,
            'period_id'         => $base['period']->id,
            'course_subject_id' => $base['csMath']->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        $finalSubjectResult = FinalSubjectResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $student['enrollment']->id,
            'course_subject_id' => $base['csMath']->id,
            'final_average'     => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        $finalResult = FinalResult::create([
            'institution_id' => $base['institution']->id,
            'enrollment_id'  => $student['enrollment']->id,
            'final_average'  => 4.0,
            'final_status'   => 'PROMOVIDO',
        ]);

        // Verificación previa en BD
        $this->assertDatabaseHas('period_results', ['id' => $periodResult->id]);
        $this->assertDatabaseHas('final_subject_results', ['id' => $finalSubjectResult->id]);
        $this->assertDatabaseHas('final_results', ['id' => $finalResult->id]);

        // ACT: Eliminación directa mediante Eloquent
        $periodResult->delete();

        // ASSERT: PeriodResult eliminado
        $this->assertDatabaseMissing('period_results', ['id' => $periodResult->id]);

        // ASSERT: FinalSubjectResult y FinalResult deben haber sido invalidados (eliminados)
        $this->assertDatabaseMissing('final_subject_results', ['id' => $finalSubjectResult->id]);
        $this->assertDatabaseMissing('final_results', ['id' => $finalResult->id]);
    }

    /**
     * Test 2: Eliminación de una Grade mediante el endpoint real de GradeController::destroy.
     * Debe verificar el flujo completo: Grade -> eliminación de PeriodResult -> invalidación de FinalSubjectResult y FinalResult.
     */
    public function test_2_deleting_grade_via_controller_endpoint_invalidates_final_subject_result_and_final_result(): void
    {
        $base = $this->createAcademicBase();
        $student = $this->createStudentWithEnrollment($base, '10000002');

        $activity = Activity::create([
            'institution_id'   => $base['institution']->id,
            'assignment_id'    => $base['assignmentMath']->id,
            'period_id'        => $base['period']->id,
            'name'             => 'Examen Parcial',
            'percentage'       => 100,
            'is_active'        => true,
        ]);

        $grade = Grade::create([
            'institution_id' => $base['institution']->id,
            'enrollment_id'  => $student['enrollment']->id,
            'activity_id'    => $activity->id,
            'graded_by'      => $base['teacherUser']->id,
            'value'          => 4.5,
        ]);

        $periodResult = PeriodResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $student['enrollment']->id,
            'period_id'         => $base['period']->id,
            'course_subject_id' => $base['csMath']->id,
            'subject_average'   => 4.5,
            'approval_status'   => 'APPROVED',
        ]);

        $finalSubjectResult = FinalSubjectResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $student['enrollment']->id,
            'course_subject_id' => $base['csMath']->id,
            'final_average'     => 4.5,
            'approval_status'   => 'APPROVED',
        ]);

        $finalResult = FinalResult::create([
            'institution_id' => $base['institution']->id,
            'enrollment_id'  => $student['enrollment']->id,
            'final_average'  => 4.5,
            'final_status'   => 'PROMOVIDO',
        ]);

        // Verificación previa
        $this->assertDatabaseHas('grades', ['id' => $grade->id]);
        $this->assertDatabaseHas('period_results', ['id' => $periodResult->id]);
        $this->assertDatabaseHas('final_subject_results', ['id' => $finalSubjectResult->id]);
        $this->assertDatabaseHas('final_results', ['id' => $finalResult->id]);

        // ACT: Petición HTTP DELETE al endpoint real de GradeController::destroy
        $response = $this->actingAs($base['teacherUser'])->deleteJson("/api/grades/{$grade->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('grades', ['id' => $grade->id]);
        $this->assertDatabaseMissing('period_results', ['id' => $periodResult->id]);

        // ASSERT: FinalSubjectResult y FinalResult deben haber sido invalidados por la cascada del observador
        $this->assertDatabaseMissing('final_subject_results', ['id' => $finalSubjectResult->id]);
        $this->assertDatabaseMissing('final_results', ['id' => $finalResult->id]);
    }

    /**
     * Test 3: Aislamiento entre dos estudiantes de la misma sección y materia.
     * Eliminar el PeriodResult del estudiante A no debe afectar al estudiante B.
     */
    public function test_3_deleting_period_result_preserves_other_student_final_results(): void
    {
        $base = $this->createAcademicBase();
        $studentA = $this->createStudentWithEnrollment($base, '10000003');
        $studentB = $this->createStudentWithEnrollment($base, '10000004');

        // Estudiante A
        $prA = PeriodResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $studentA['enrollment']->id,
            'period_id'         => $base['period']->id,
            'course_subject_id' => $base['csMath']->id,
            'subject_average'   => 3.5,
            'approval_status'   => 'APPROVED',
        ]);
        $fsrA = FinalSubjectResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $studentA['enrollment']->id,
            'course_subject_id' => $base['csMath']->id,
            'final_average'     => 3.5,
            'approval_status'   => 'APPROVED',
        ]);
        $frA = FinalResult::create([
            'institution_id' => $base['institution']->id,
            'enrollment_id'  => $studentA['enrollment']->id,
            'final_average'  => 3.5,
            'final_status'   => 'PROMOVIDO',
        ]);

        // Estudiante B
        $prB = PeriodResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $studentB['enrollment']->id,
            'period_id'         => $base['period']->id,
            'course_subject_id' => $base['csMath']->id,
            'subject_average'   => 4.2,
            'approval_status'   => 'APPROVED',
        ]);
        $fsrB = FinalSubjectResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $studentB['enrollment']->id,
            'course_subject_id' => $base['csMath']->id,
            'final_average'     => 4.2,
            'approval_status'   => 'APPROVED',
        ]);
        $frB = FinalResult::create([
            'institution_id' => $base['institution']->id,
            'enrollment_id'  => $studentB['enrollment']->id,
            'final_average'  => 4.2,
            'final_status'   => 'PROMOVIDO',
        ]);

        // ACT: Eliminar PeriodResult de Estudiante A
        $prA->delete();

        // ASSERT: Estudiante A pierde sus resultados finales
        $this->assertDatabaseMissing('final_subject_results', ['id' => $fsrA->id]);
        $this->assertDatabaseMissing('final_results', ['id' => $frA->id]);

        // ASSERT: Estudiante B conserva todos sus resultados intactos
        $this->assertDatabaseHas('period_results', ['id' => $prB->id]);
        $this->assertDatabaseHas('final_subject_results', ['id' => $fsrB->id]);
        $this->assertDatabaseHas('final_results', ['id' => $frB->id]);
    }

    /**
     * Test 4: Aislamiento entre materias del mismo estudiante (Matemáticas y Español).
     * Eliminar PeriodResult de Matemáticas debe invalidar FinalSubjectResult de Matemáticas
     * y FinalResult del estudiante, pero NO debe eliminar FinalSubjectResult de Español.
     */
    public function test_4_deleting_period_result_preserves_other_subject_final_results_for_same_student(): void
    {
        $base = $this->createAcademicBase();
        $student = $this->createStudentWithEnrollment($base, '10000005');

        // Materia 2: Español
        $subjectSpanish = Subject::create([
            'institution_id' => $base['institution']->id,
            'area_id'        => $base['area']->id,
            'code'           => 'ESP-10',
            'name'           => 'Español',
            'is_active'      => true,
        ]);
        $csSpanish = CourseSubject::create([
            'institution_id' => $base['institution']->id,
            'course_id'      => $base['course']->id,
            'subject_id'     => $subjectSpanish->id,
            'weekly_hours'   => 4,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        // Matemáticas
        $prMath = PeriodResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $student['enrollment']->id,
            'period_id'         => $base['period']->id,
            'course_subject_id' => $base['csMath']->id,
            'subject_average'   => 3.8,
            'approval_status'   => 'APPROVED',
        ]);
        $fsrMath = FinalSubjectResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $student['enrollment']->id,
            'course_subject_id' => $base['csMath']->id,
            'final_average'     => 3.8,
            'approval_status'   => 'APPROVED',
        ]);

        // Español
        $prSpanish = PeriodResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $student['enrollment']->id,
            'period_id'         => $base['period']->id,
            'course_subject_id' => $csSpanish->id,
            'subject_average'   => 4.5,
            'approval_status'   => 'APPROVED',
        ]);
        $fsrSpanish = FinalSubjectResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $student['enrollment']->id,
            'course_subject_id' => $csSpanish->id,
            'final_average'     => 4.5,
            'approval_status'   => 'APPROVED',
        ]);

        // Resultado Final Anual
        $finalResult = FinalResult::create([
            'institution_id' => $base['institution']->id,
            'enrollment_id'  => $student['enrollment']->id,
            'final_average'  => 4.15,
            'final_status'   => 'PROMOVIDO',
        ]);

        // ACT: Eliminar PeriodResult de Matemáticas
        $prMath->delete();

        // ASSERT: Matemáticas se invalida
        $this->assertDatabaseMissing('final_subject_results', ['id' => $fsrMath->id]);

        // ASSERT: FinalResult se invalida (promedio y promoción anual quedan desfasados)
        $this->assertDatabaseMissing('final_results', ['id' => $finalResult->id]);

        // ASSERT: Español permanece intacto
        $this->assertDatabaseHas('period_results', ['id' => $prSpanish->id]);
        $this->assertDatabaseHas('final_subject_results', ['id' => $fsrSpanish->id]);
    }

    /**
     * Test 5: Eliminación de PeriodResult cuando no existen FinalSubjectResult ni FinalResult.
     * No debe producir excepción ni fallos por null pointer.
     */
    public function test_5_deleting_period_result_without_final_results_does_not_throw_exception(): void
    {
        $base = $this->createAcademicBase();
        $student = $this->createStudentWithEnrollment($base, '10000006');

        $periodResult = PeriodResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $student['enrollment']->id,
            'period_id'         => $base['period']->id,
            'course_subject_id' => $base['csMath']->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        // Aseguramos que no existen resultados finales
        $this->assertDatabaseMissing('final_subject_results', ['enrollment_id' => $student['enrollment']->id]);
        $this->assertDatabaseMissing('final_results', ['enrollment_id' => $student['enrollment']->id]);

        // ACT: Eliminar PeriodResult directamente
        $periodResult->delete();

        // ASSERT: PeriodResult eliminado limpiamente sin excepciones
        $this->assertDatabaseMissing('period_results', ['id' => $periodResult->id]);
    }
}
