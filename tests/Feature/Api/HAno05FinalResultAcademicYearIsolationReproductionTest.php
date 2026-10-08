<?php

namespace Tests\Feature\Api;

use App\Enums\AcademicStage;
use App\Enums\ReportType;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\FinalResultService;
use App\Services\ReportCardService;
use App\Services\ResultService;
use App\Services\StudentSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * TEST DE AUDITORÍA Y REPRODUCCIÓN - H-AÑO-05
 *
 * Objetivo:
 * Auditar el flujo de RESULTADOS FINALES para determinar si una matrícula inconsistente
 * (section_id = sección 2026, academic_year_id = 2027, status = ACTIVE) puede provocar
 * que resultados finales de otro año lectivo sean incluidos en:
 * - ranking final (FinalResultService::calculateRanking);
 * - promedio de grupo (StudentSummaryService::calculateFinalSummary y ReportCardService::generateForSection);
 * - total de estudiantes (StudentSummaryService::calculateFinalSummary);
 * - consulta de resultados finales por sección (ResultService::getFinalResults);
 * - boletín final individual y masivo.
 */
class HAno05FinalResultAcademicYearIsolationReproductionTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private GradingSystem $gradingSystem;
    private GradingScale $scaleSuperior;
    private GradingScale $scaleBasico;

    private AcademicYear $year2026;
    private AcademicYear $year2027;

    private Period $period2026;
    private Period $period2027;

    private Course $course;
    private Section $section2026;
    private Section $section2027;

    private Teacher $teacher;
    private User $teacherUser;
    private User $adminUser;

    private Subject $subjectMath;
    private CourseSubject $courseSubjectMath;

    private AcademicAssignment $assignment2026;
    private AcademicAssignment $assignment2027;

    private Student $studentA;
    private Student $studentB;

    private Enrollment $enrollmentA;
    private Enrollment $enrollmentB;

    private FinalResultService $finalResultService;
    private StudentSummaryService $summaryService;
    private ReportCardService $reportCardService;
    private ResultService $resultService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
        Storage::fake('local');

        $this->finalResultService = app(FinalResultService::class);
        $this->summaryService = app(StudentSummaryService::class);
        $this->reportCardService = app(ReportCardService::class);
        $this->resultService = app(ResultService::class);

        // 1. Institución
        $this->institution = Institution::create([
            'name'        => 'Institución H-AÑO-05 Audit',
            'city'        => 'Santander de Quilichao',
            'rector_name' => 'Rector Auditoría Final',
            'is_active'   => true,
        ]);

        // 2. Admin & Docente
        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        $this->adminUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'email'          => 'admin.audit05@test.com',
        ]);
        $this->adminUser->roles()->attach($roleAdmin);

        $roleTeacher = Role::where('name', 'DOCENTE')->first();
        $this->teacherUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'email'          => 'teacher.audit05@test.com',
        ]);
        $this->teacherUser->roles()->attach($roleTeacher);
        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->teacherUser->id,
            'document'       => 'DOC-TEACHER-05',
            'is_active'      => true,
        ]);

        // 3. Sistema de Calificación y Escalas
        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Numérico H-AÑO-05',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 2,
            'is_active'      => true,
        ]);

        $this->scaleBasico = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Básico',
            'abbreviation'      => 'BS',
            'min_score'         => 3.0,
            'max_score'         => 3.99,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        $this->scaleSuperior = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Superior',
            'abbreviation'      => 'S',
            'min_score'         => 4.6,
            'max_score'         => 5.0,
            'order'             => 4,
            'is_passing'        => true,
        ]);

        // 4. Años Académicos 2026 y 2027
        $this->year2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $this->year2027 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2027,
            'start_date'        => '2027-01-15',
            'end_date'          => '2027-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        // 5. Períodos (CERRADOS para permitir cálculo de resultados finales)
        $this->period2026 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->year2026->id,
            'name'             => 'Periodo Único 2026',
            'number'           => 1,
            'percentage'       => 100,
            'start_date'       => '2026-01-15',
            'end_date'         => '2026-11-30',
            'status'           => 'CLOSED',
            'is_active'        => true,
        ]);

        $this->period2027 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->year2027->id,
            'name'             => 'Periodo Único 2027',
            'number'           => 1,
            'percentage'       => 100,
            'start_date'       => '2027-01-15',
            'end_date'         => '2027-11-30',
            'status'           => 'CLOSED',
            'is_active'        => true,
        ]);

        // 6. Curso, Asignatura y Secciones
        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Décimo',
            'level'          => 10,
            'academic_stage' => AcademicStage::ACADEMIC->value,
            'is_active'      => true,
        ]);

        $this->section2026 = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->year2026->id,
            'course_id'        => $this->course->id,
            'name'             => '10-A',
            'is_active'        => true,
        ]);

        $this->section2027 = Section::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->year2027->id,
            'course_id'        => $this->course->id,
            'name'             => '10-A',
            'is_active'        => true,
        ]);

        $area = \App\Models\Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Ciencias Exactas',
            'is_active'      => true,
        ]);

        $this->subjectMath = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Matemáticas Avanzadas',
            'code'           => 'MAT-ADV',
            'is_active'      => true,
        ]);

        $this->courseSubjectMath = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subjectMath->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        $this->assignment2026 = AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->year2026->id,
            'section_id'        => $this->section2026->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'teacher_id'        => $this->teacher->id,
            'is_active'         => true,
        ]);

        $this->assignment2027 = AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->year2027->id,
            'section_id'        => $this->section2027->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'teacher_id'        => $this->teacher->id,
            'is_active'         => true,
        ]);

        // 7. Estudiantes
        $userStudentA = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'A (2026)',
        ]);
        $this->studentA = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userStudentA->id,
            'document'       => 'DOC-A-2026',
            'is_active'      => true,
        ]);

        $this->enrollmentA = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->studentA->id,
            'academic_year_id' => $this->year2026->id,
            'section_id'       => $this->section2026->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        $userStudentB = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'B (2027)',
        ]);
        $this->studentB = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userStudentB->id,
            'document'       => 'DOC-B-2027',
            'is_active'      => true,
        ]);

        $this->enrollmentB = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->studentB->id,
            'academic_year_id' => $this->year2027->id,
            'section_id'       => $this->section2027->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2027-02-01',
            'is_active'        => true,
        ]);
    }

    /**
     * CASO 1 — DATOS NORMALES:
     * Verificar que con datos limpios e íntegros:
     * - Los resultados finales de 2026 solo consideran estudiantes de 2026.
     * - Los resultados finales de 2027 solo consideran estudiantes de 2027.
     * - Los rankings finales son totalmente independientes.
     */
    public function test_normal_case_final_results_and_rankings_are_isolated_by_academic_year(): void
    {
        // 1. Crear resultados finales por materia para Estudiante A (2026, promedio 4.8)
        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->scaleSuperior->id,
            'final_average'     => 4.80,
            'is_failed'         => false,
            'approval_status'   => 'APPROVED',
        ]);

        // 2. Crear resultados finales por materia para Estudiante B (2027, promedio 3.5)
        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollmentB->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->scaleBasico->id,
            'final_average'     => 3.50,
            'is_failed'         => false,
            'approval_status'   => 'APPROVED',
        ]);

        // 3. Calcular resultados finales por sección para 2026
        $calcSection2026 = $this->finalResultService->calculateForSection($this->section2026->id);
        $this->assertCount(1, $calcSection2026['results']);
        $finalA = FinalResult::where('enrollment_id', $this->enrollmentA->id)->first();
        $this->assertNotNull($finalA);
        $this->assertEquals(1, $finalA->ranking_position);
        $this->assertEquals(4.80, $finalA->final_average);

        // 4. Calcular resultados finales por sección para 2027
        $calcSection2027 = $this->finalResultService->calculateForSection($this->section2027->id);
        $this->assertCount(1, $calcSection2027['results']);
        $finalB = FinalResult::where('enrollment_id', $this->enrollmentB->id)->first();
        $this->assertNotNull($finalB);
        $this->assertEquals(1, $finalB->ranking_position);
        $this->assertEquals(3.50, $finalB->final_average);

        // 5. Verificar que el ranking final en 2026 no incluye al estudiante de 2027
        $this->assertEquals(1, $finalA->ranking_position);
        $this->assertEquals(1, $finalB->ranking_position);

        // 6. Verificar resumen final individual y masivo en StudentSummaryService
        $summaryA = $this->summaryService->make($this->enrollmentA, null);
        $this->assertEquals(4.80, $summaryA->average);
        $this->assertEquals(1, $summaryA->ranking_position);
        $this->assertEquals(1, $summaryA->total_students);
        $this->assertEquals(4.80, $summaryA->group_average);

        $summaryB = $this->summaryService->make($this->enrollmentB, null);
        $this->assertEquals(3.50, $summaryB->average);
        $this->assertEquals(1, $summaryB->ranking_position);
        $this->assertEquals(1, $summaryB->total_students);
        $this->assertEquals(3.50, $summaryB->group_average);

        // 7. Consulta de API de resultados finales por sección
        $this->actingAs($this->adminUser);
        $api2026 = $this->resultService->getFinalResults($this->section2026->id);
        $this->assertCount(1, $api2026['results']);
        $this->assertEquals($this->enrollmentA->id, $api2026['results'][0]->enrollment_id);

        $api2027 = $this->resultService->getFinalResults($this->section2027->id);
        $this->assertCount(1, $api2027['results']);
        $this->assertEquals($this->enrollmentB->id, $api2027['results'][0]->enrollment_id);
    }

    /**
     * CASO 2 — ENROLLMENT INCONSISTENTE FORZADO EN BD (DEFENSA EN PROFUNDIDAD / HARDENING):
     * Si se fuerza directamente en BD:
     * - section_id = sección 2026
     * - academic_year_id = año 2027
     * - status = ACTIVE
     *
     * Demostrar qué consultas de FinalResult NO tienen filtro de academic_year_id
     * y el impacto en ranking final, promedio de grupo y consultas visibles.
     */
    public function test_inconsistent_enrollment_contaminates_final_ranking_and_summary_metrics(): void
    {
        // 1. Estudiante A legítimo en 2026 con promedio 4.80
        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->scaleSuperior->id,
            'final_average'     => 4.80,
            'is_failed'         => false,
            'approval_status'   => 'APPROVED',
        ]);
        $this->finalResultService->calculateForStudent($this->enrollmentA);
        $finalA = FinalResult::where('enrollment_id', $this->enrollmentA->id)->first();
        $this->assertEquals(1, $finalA->ranking_position);

        // 2. Forzar matrícula inconsistente de 2027 en sección de 2026
        $userStudentC = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Inconsistent',
            'last_name'      => 'Student C (2027)',
        ]);
        $studentC = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userStudentC->id,
            'document'       => 'DOC-C-2027',
            'is_active'      => true,
        ]);

        $inconsistentEnrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $studentC->id,
            'academic_year_id' => $this->year2027->id, // INCONSISTENTE: año 2027
            'section_id'       => $this->section2026->id, // pero en sección de 2026
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        // Crear FinalResult para la matrícula inconsistente con promedio superior (4.90)
        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $inconsistentEnrollment->id,
            'grading_scale_id' => $this->scaleSuperior->id,
            'final_average'    => 4.90,
            'final_status'     => 'APPROVED',
            'is_promoted'      => true,
            'failed_subjects'  => 0,
        ]);

        // 3. HARDENING EN FinalResultService::calculateForSection($section2026->id)
        // La consulta L. 128 ahora aísla por academic_year_id de la sección.
        // La matrícula inconsistente NO es procesada por el recálculo masivo de la sección 2026:
        $calcSection2026 = $this->finalResultService->calculateForSection($this->section2026->id);
        $this->assertCount(1, $calcSection2026['results'], 'calculateForSection solo debe procesar matrículas legítimas de 2026');
        $this->assertEquals($this->enrollmentA->id, $calcSection2026['results'][0]->enrollment_id);
        $this->assertArrayNotHasKey($inconsistentEnrollment->id, $calcSection2026['errors']);

        // 4. HARDENING EN FinalResultService::calculateRanking($section2026->id)
        // La consulta L. 199 ahora filtra por academic_year_id de la sección.
        // El FinalResult del estudiante corrupto C (2027) NO entra al ranking de la sección 2026:
        $this->finalResultService->calculateRanking($this->section2026->id);

        $finalA->refresh();
        $finalC = FinalResult::where('enrollment_id', $inconsistentEnrollment->id)->first();

        // Estudiante A legítimo (2026) conserva Puesto 1
        $this->assertEquals(1, $finalA->ranking_position, 'Estudiante A legítimo de 2026 conserva puesto 1');
        // El estudiante corrupto C (2027) no recibe puesto dentro del ranking de la sección 2026
        $this->assertNull($finalC->ranking_position, 'Estudiante C de 2027 queda excluido del ranking de 2026');

        // 5. HARDENING EN StudentSummaryService::calculateFinalSummary() [H-AÑO-05 Paso 2]
        // Fallback sin contexto: group_average y total_students deben aislarse estrictamente por academic_year_id.
        // La matrícula corrupta C (año 2027, promedio 4.90) NO debe alterar el resumen del estudiante legítimo de 2026.
        $summaryA = $this->summaryService->make($this->enrollmentA, null);

        // Sin el filtro de academic_year_id: total_students sería 2 y group_average sería 4.85.
        // Con el hardening:
        $this->assertEquals(4.80, $summaryA->average, 'Promedio individual legítimo continúa en 4.80 sin cambios');
        $this->assertEquals(1, $summaryA->total_students, 'total_students debe ser 1 (excluye matrícula inconsistente de 2027)');
        $this->assertEquals(4.80, $summaryA->group_average, 'group_average debe ser 4.80 (excluye promedio 4.90 de matrícula inconsistente)');

        // Verificar que si el contexto provee valores explícitos, se respetan sin alteración
        $summaryContext = $this->summaryService->make($this->enrollmentA, null, [
            'total_students' => 20,
            'group_average'  => 4.15,
        ]);
        $this->assertEquals(20, $summaryContext->total_students, 'Rama $context total_students se respeta');
        $this->assertEquals(4.15, $summaryContext->group_average, 'Rama $context group_average se respeta');

        // 6. HARDENING EN ReportCardService::generateForSection() [H-AÑO-05 Paso 3]
        // Durante la generación masiva del boletín final de la sección 2026:
        // El promedio de grupo (group_average) debe calcularse aislando estrictamente por academic_year_id de la sección.
        // La matrícula corrupta C (año 2027, promedio 4.90) NO debe alterar el promedio grupal.
        // Valor esperado: 4.80 (y NO 4.85).
        $capturedReportData = null;
        $mockPdf = $this->mock(\App\Services\Generators\PdfGenerator::class);
        $mockPdf->shouldReceive('generateAndStore')
            ->once()
            ->withArgs(function ($data, $path) use (&$capturedReportData) {
                $capturedReportData = $data;
                return true;
            })
            ->andReturn('reports/test.pdf');

        $reportService = app(ReportCardService::class);
        $resultsMassive = $reportService->generateForSection(
            $this->section2026->id,
            null,
            ReportType::FINAL,
            $this->adminUser
        );

        $this->assertCount(1, $resultsMassive, 'Solo se genera boletín para la matrícula legítima de 2026');
        $this->assertEquals($this->enrollmentA->id, $resultsMassive[0]->enrollment_id);
        $this->assertNotNull($capturedReportData);
        $this->assertEquals(4.80, $capturedReportData->summary->group_average, 'El promedio grupal en generación masiva final debe ser 4.80 y no 4.85');

        $html = view('reports.report-card', ['data' => $capturedReportData])->render();
        $this->assertStringContainsString('Promedio del grupo:</strong> 4.80', $html);
        $this->assertStringNotContainsString('4.85', $html);

        // 7. HARDENING EN ResultService::getFinalResults() [H-AÑO-05 Paso 4]
        // Consulta de resultados finales para la sección 2026:
        // Debe filtrar estrictamente por academic_year_id de la sección.
        // La matrícula corrupta C (año 2027) debe quedar EXCLUIDA de la lista de resultados finales de la sección 2026.
        $this->actingAs($this->adminUser);
        $finalResults2026 = $this->resultService->getFinalResults($this->section2026->id);

        $this->assertCount(1, $finalResults2026['results'], 'getFinalResults solo debe devolver resultados de matrículas del año de la sección');
        $this->assertEquals($this->enrollmentA->id, $finalResults2026['results'][0]->enrollment_id);

        // Verificar también a través del endpoint HTTP /api/results/final
        $responseApi = $this->getJson("/api/results/final?section_id={$this->section2026->id}");
        $responseApi->assertStatus(200);
        $responseApi->assertJsonCount(1, 'data.results');
        $this->assertEquals($this->enrollmentA->id, $responseApi->json('data.results.0.enrollment_id'));
    }

    /**
     * INVARIANTES DEL SISTEMA:
     * Demostrar que mediante flujos normales de la API NO es posible crear ni transferir
     * una matrícula con section_id de un año y academic_year_id de otro año.
     */
    public function test_system_invariants_prevent_cross_year_enrollment_in_normal_flows(): void
    {
        $this->actingAs($this->adminUser);

        // 1. Intentar crear Enrollment asignando una sección que pertenece a otro año lectivo
        $userNew = User::factory()->create(['institution_id' => $this->institution->id]);
        $studentNew = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userNew->id,
            'document'       => 'DOC-NEW-INVARIANT',
            'is_active'      => true,
        ]);

        // POST /api/enrollments pasando año 2027 pero sección 2026
        $responseCreate = $this->postJson("/api/academic-years/{$this->year2027->id}/enrollments", [
            'student_id'      => $studentNew->id,
            'section_id'      => $this->section2026->id, // Sección de 2026 en año 2027
            'enrollment_date' => '2027-02-01',
        ]);
        $responseCreate->assertStatus(422);
        $responseCreate->assertJsonValidationErrors(['section_id']);

        // 2. Intentar transferir Enrollment a sección de otro año lectivo
        $responseTransfer = $this->putJson("/api/enrollments/{$this->enrollmentA->id}", [
            'section_id' => $this->section2027->id, // Intentar mover matrícula 2026 a sección 2027
        ]);
        $responseTransfer->assertStatus(422);
        $responseTransfer->assertJsonValidationErrors(['section_id']);
    }
}
