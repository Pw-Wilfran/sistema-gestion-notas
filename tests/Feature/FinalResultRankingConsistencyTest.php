<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Course;
use App\Models\Section;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\AcademicAssignment;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Enrollment;
use App\Models\FinalSubjectResult;
use App\Models\FinalResult;
use App\Models\User;
use App\Services\FinalResultService;
use Laravel\Sanctum\Sanctum;
use Illuminate\Foundation\Testing\RefreshDatabase;

class FinalResultRankingConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function createAcademicBase(): array
    {
        $institution = Institution::create(['name' => 'Colegio H-RES-04', 'is_active' => true]);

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

        GradingScale::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'Bajo',
            'abbreviation'      => 'B',
            'min_score'         => 0.0,
            'max_score'         => 2.99,
            'order'             => 1,
            'is_passing'        => false,
        ]);

        GradingScale::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'Básico',
            'abbreviation'      => 'BS',
            'min_score'         => 3.0,
            'max_score'         => 3.99,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        GradingScale::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'Alto',
            'abbreviation'      => 'A',
            'min_score'         => 4.0,
            'max_score'         => 4.59,
            'order'             => 3,
            'is_passing'        => true,
        ]);

        GradingScale::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => 'Superior',
            'abbreviation'      => 'S',
            'min_score'         => 4.6,
            'max_score'         => 5.0,
            'order'             => 4,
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

        // Periodo cerrado requerido para cálculo final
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
            'academic_year_id' => $academicYear->id,
            'course_id'        => $course->id,
            'name'             => '10-A',
            'is_active'        => true,
        ]);

        $area = Area::create([
            'institution_id' => $institution->id,
            'name'           => 'Ciencias Exactas',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $institution->id,
            'area_id'        => $area->id,
            'name'           => 'Matemáticas',
            'code'           => 'MAT10',
            'is_active'      => true,
        ]);

        $courseSubject = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $subject->id,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $teacherUser = User::factory()->create([
            'institution_id' => $institution->id,
        ]);
        $teacher = Teacher::create([
            'institution_id' => $institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => 'DOC_TEACHER',
            'is_active'      => true,
        ]);

        $assignment = AcademicAssignment::create([
            'institution_id'    => $institution->id,
            'academic_year_id'  => $academicYear->id,
            'section_id'        => $section->id,
            'course_subject_id' => $courseSubject->id,
            'teacher_id'        => $teacher->id,
            'is_active'         => true,
        ]);

        return compact('institution', 'gradingSystem', 'academicYear', 'period', 'course', 'section', 'courseSubject');
    }

    private function createStudentWithFinalSubject(array $base, string $doc, float $subjectAverage): array
    {
        $user = User::factory()->create([
            'institution_id' => $base['institution']->id,
        ]);
        $user->roles()->attach(3); // ESTUDIANTE

        $student = Student::create([
            'institution_id'  => $base['institution']->id,
            'user_id'         => $user->id,
            'document'        => $doc,
            'is_active'       => true,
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

        $fsr = FinalSubjectResult::create([
            'institution_id'    => $base['institution']->id,
            'enrollment_id'     => $enrollment->id,
            'course_subject_id' => $base['courseSubject']->id,
            'final_average'     => $subjectAverage,
            'approval_status'   => $subjectAverage >= 3.0 ? 'APPROVED' : 'FAILED',
            'is_failed'         => $subjectAverage < 3.0,
        ]);

        return compact('user', 'student', 'enrollment', 'fsr');
    }

    /**
     * Test 1: H-RES-04 Reproducción exacta.
     * Escenario A=4.5 (rank 1), B=4.0 (rank 2), C=3.5 (rank 3).
     * Se sube C a 4.8 y se calcula SOLO el estudiante C.
     * C debe pasar a rank 1, A a rank 2 y B a rank 3.
     */
    public function test_individual_final_result_calculation_recalculates_entire_section_ranking(): void
    {
        $base = $this->createAcademicBase();

        $studentA = $this->createStudentWithFinalSubject($base, 'DOC_A', 4.5);
        $studentB = $this->createStudentWithFinalSubject($base, 'DOC_B', 4.0);
        $studentC = $this->createStudentWithFinalSubject($base, 'DOC_C', 3.5);

        /** @var FinalResultService $service */
        $service = app(FinalResultService::class);

        // Cálculo inicial de toda la sección
        $service->calculateForSection($base['section']->id);

        $this->assertEquals(1, FinalResult::where('enrollment_id', $studentA['enrollment']->id)->value('ranking_position'));
        $this->assertEquals(2, FinalResult::where('enrollment_id', $studentB['enrollment']->id)->value('ranking_position'));
        $this->assertEquals(3, FinalResult::where('enrollment_id', $studentC['enrollment']->id)->value('ranking_position'));

        // Modificamos el resultado de C para que tenga el promedio más alto: 4.8
        $studentC['fsr']->update([
            'final_average'   => 4.8,
            'approval_status' => 'APPROVED',
            'is_failed'       => false,
        ]);

        // Ejecutamos ÚNICAMENTE el cálculo individual de C
        $resultC = $service->calculateForStudent($studentC['enrollment']->id);

        // Verificamos que el resultado devuelto de C tenga el puesto correcto
        $this->assertEquals(4.8, (float) $resultC->final_average);
        $this->assertEquals(1, $resultC->ranking_position, 'El estudiante C debe ser puesto 1 tras superar a A y B.');

        // Verificamos que los demás estudiantes de la sección hayan sido recalculados de forma consistente
        $resA = FinalResult::where('enrollment_id', $studentA['enrollment']->id)->first();
        $resB = FinalResult::where('enrollment_id', $studentB['enrollment']->id)->first();
        $resC = FinalResult::where('enrollment_id', $studentC['enrollment']->id)->first();

        $this->assertEquals(1, $resC->ranking_position, 'Estudiante C en BD debe ser ranking 1.');
        $this->assertEquals(2, $resA->ranking_position, 'Estudiante A en BD debe bajar a ranking 2.');
        $this->assertEquals(3, $resB->ranking_position, 'Estudiante B en BD debe bajar a ranking 3.');
    }

    /**
     * Test 2: Endpoint API POST /api/final-results/calculate con enrollment_id.
     * Debe actualizar el ranking de la sección consistentemente.
     */
    public function test_individual_final_result_api_endpoint_updates_section_ranking(): void
    {
        $base = $this->createAcademicBase();

        $studentA = $this->createStudentWithFinalSubject($base, 'DOC_A', 4.5);
        $studentB = $this->createStudentWithFinalSubject($base, 'DOC_B', 4.0);
        $studentC = $this->createStudentWithFinalSubject($base, 'DOC_C', 3.5);

        /** @var FinalResultService $service */
        $service = app(FinalResultService::class);
        $service->calculateForSection($base['section']->id);

        // C pasa a tener 4.9
        $studentC['fsr']->update([
            'final_average'   => 4.9,
            'approval_status' => 'APPROVED',
            'is_failed'       => false,
        ]);

        $admin = User::factory()->create(['institution_id' => $base['institution']->id]);
        $admin->roles()->attach(\App\Models\Role::where('name', 'ADMINISTRADOR')->first()->id);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/final-results/calculate', [
            'enrollment_id' => $studentC['enrollment']->id,
        ]);

        $response->assertStatus(200);
        $this->assertEquals(1, $response->json('results.ranking_position'));

        // Comprobamos la consistencia global en la base de datos
        $this->assertEquals(1, FinalResult::where('enrollment_id', $studentC['enrollment']->id)->value('ranking_position'));
        $this->assertEquals(2, FinalResult::where('enrollment_id', $studentA['enrollment']->id)->value('ranking_position'));
        $this->assertEquals(3, FinalResult::where('enrollment_id', $studentB['enrollment']->id)->value('ranking_position'));
    }

    /**
     * Test 3: Cálculo individual tras invalidación previa no deja ranking_position en null.
     */
    public function test_individual_calculation_after_invalidation_assigns_ranking_position(): void
    {
        $base = $this->createAcademicBase();

        $studentA = $this->createStudentWithFinalSubject($base, 'DOC_A', 4.5);
        $studentB = $this->createStudentWithFinalSubject($base, 'DOC_B', 3.8);

        /** @var FinalResultService $service */
        $service = app(FinalResultService::class);
        $service->calculateForSection($base['section']->id);

        // Simulamos invalidación / borrado de FinalResult para B
        FinalResult::where('enrollment_id', $studentB['enrollment']->id)->delete();
        $this->assertDatabaseMissing('final_results', ['enrollment_id' => $studentB['enrollment']->id]);

        // Calculamos individualmente a B
        $resultB = $service->calculateForStudent($studentB['enrollment']->id);

        $this->assertNotNull($resultB->ranking_position, 'El nuevo FinalResult no debe tener ranking_position nulo.');
        $this->assertEquals(2, $resultB->ranking_position);

        // Verificar en BD
        $this->assertEquals(1, FinalResult::where('enrollment_id', $studentA['enrollment']->id)->value('ranking_position'));
        $this->assertEquals(2, FinalResult::where('enrollment_id', $studentB['enrollment']->id)->value('ranking_position'));
    }

    /**
     * Test 4: Cálculo masivo por sección calcula ranking correctamente y sin overhead de ciclos.
     */
    public function test_bulk_section_calculation_calculates_ranking_once_without_loop_overhead(): void
    {
        $base = $this->createAcademicBase();

        $studentA = $this->createStudentWithFinalSubject($base, 'DOC_A', 4.2);
        $studentB = $this->createStudentWithFinalSubject($base, 'DOC_B', 4.7);
        $studentC = $this->createStudentWithFinalSubject($base, 'DOC_C', 3.1);

        /** @var FinalResultService $service */
        $service = app(FinalResultService::class);

        $res = $service->calculateForSection($base['section']->id);

        $this->assertEmpty($res['errors']);
        $this->assertCount(3, $res['results']);

        // B (4.7) puesto 1, A (4.2) puesto 2, C (3.1) puesto 3
        $this->assertEquals(1, FinalResult::where('enrollment_id', $studentB['enrollment']->id)->value('ranking_position'));
        $this->assertEquals(2, FinalResult::where('enrollment_id', $studentA['enrollment']->id)->value('ranking_position'));
        $this->assertEquals(3, FinalResult::where('enrollment_id', $studentC['enrollment']->id)->value('ranking_position'));
    }
}
