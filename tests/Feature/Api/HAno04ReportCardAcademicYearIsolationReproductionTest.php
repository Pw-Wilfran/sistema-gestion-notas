<?php

namespace Tests\Feature\Api;

use App\Enums\AcademicStage;
use App\Enums\ReportType;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Generators\PdfGenerator;
use App\Services\ReportCardService;
use App\Services\StudentSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * TEST DE AUDITORÍA Y REPRODUCCIÓN - HALLAZGO H-AÑO-04
 *
 * Objetivo:
 * Determinar si la generación/consulta de boletines y reportes académicos:
 * 1. Aísla correctamente estudiantes, notas y rankings entre años académicos distintos (2026 vs 2027).
 * 2. Valida la coherencia de parámetros (section_id, period_id, enrollment_id) a nivel de servicio y controlador.
 * 3. Identifica si una inconsistencia forzada en base de datos (Enrollment corrupto) podría alterar
 *    la generación masiva de boletines o el cálculo de rankings/promedios.
 */
class HAno04ReportCardAcademicYearIsolationReproductionTest extends TestCase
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

    private ReportCardService $reportCardService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
        Storage::fake('local');

        $this->reportCardService = app(ReportCardService::class);

        // 1. Institución
        $this->institution = Institution::create([
            'name'        => 'Institución H-AÑO-04 Audit',
            'city'        => 'Santander de Quilichao',
            'rector_name' => 'Rector Auditoría',
            'is_active'   => true,
        ]);

        // 2. Admin & Docente
        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        $this->adminUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'is_active'      => true,
        ]);
        $this->adminUser->roles()->attach($roleAdmin->id);

        $this->teacherUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Profesor',
            'last_name'      => 'Titular',
            'is_active'      => true,
        ]);
        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->teacherUser->id,
            'document'       => 'DOC-TEACHER-01',
            'is_active'      => true,
        ]);

        // 3. Sistema de calificación
        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Cuantitativo 0-5',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->scaleBasico = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'BÁSICO',
            'min_score'         => 3.0,
            'max_score'         => 3.9,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        $this->scaleSuperior = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'SUPERIOR',
            'min_score'         => 4.6,
            'max_score'         => 5.0,
            'order'             => 4,
            'is_passing'        => true,
        ]);

        // 4. Años académicos 2026 y 2027
        $this->year2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $this->year2027 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2027,
            'status'            => 'ACTIVE',
            'start_date'        => '2027-01-15',
            'end_date'          => '2027-11-30',
            'is_active'         => true,
        ]);

        // 5. Períodos correspondientes a cada año
        $this->period2026 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->year2026->id,
            'name'             => 'Periodo 1 2026',
            'number'           => 1,
            'percentage'       => 25,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-04-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period2027 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->year2027->id,
            'name'             => 'Periodo 1 2027',
            'number'           => 1,
            'percentage'       => 25,
            'start_date'       => '2027-02-01',
            'end_date'         => '2027-04-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 6. Curso común y secciones homónimas ('10-A') en cada año
        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Décimo',
            'level'          => 10,
            'academic_stage' => AcademicStage::ACADEMIC,
            'is_active'      => true,
        ]);

        $this->section2026 = Section::create([
            'institution_id'      => $this->institution->id,
            'course_id'           => $this->course->id,
            'academic_year_id'    => $this->year2026->id,
            'name'                => '10-A',
            'director_teacher_id' => $this->teacher->id,
            'is_active'           => true,
        ]);

        $this->section2027 = Section::create([
            'institution_id'      => $this->institution->id,
            'course_id'           => $this->course->id,
            'academic_year_id'    => $this->year2027->id,
            'name'                => '10-A',
            'director_teacher_id' => $this->teacher->id,
            'is_active'           => true,
        ]);

        // 7. Materia & Asignaciones
        $area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Ciencias Exactas',
            'is_active'      => true,
        ]);

        $this->subjectMath = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Matemáticas',
            'code'           => 'MAT-10',
            'is_active'      => true,
        ]);

        $this->courseSubjectMath = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subjectMath->id,
            'weekly_hours'   => 4,
            'annual_hours'   => 160,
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

        // 8. Estudiantes y matrículas válidas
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

        // 9. Resultados de Periodo y Finales distintos
        // Estudiante A (2026): PeriodResult = 4.8 (Superior), FinalResult = 4.8
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->period2026->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->scaleSuperior->id,
            'subject_average'   => 4.8,
            'approval_status'   => 'APPROVED',
        ]);

        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->scaleSuperior->id,
            'final_average'     => 4.8,
            'approval_status'   => 'APPROVED',
            'ranking_position'  => 1,
            'periods_failed'    => 0,
            'is_failed'         => false,
        ]);

        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollmentA->id,
            'grading_scale_id' => $this->scaleSuperior->id,
            'final_average'    => 4.8,
            'final_status'     => 'APPROVED',
            'ranking_position' => 1,
            'is_promoted'      => true,
            'failed_subjects'  => 0,
        ]);

        // Estudiante B (2027): PeriodResult = 3.5 (Básico), FinalResult = 3.5
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollmentB->id,
            'period_id'         => $this->period2027->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->scaleBasico->id,
            'subject_average'   => 3.5,
            'approval_status'   => 'APPROVED',
        ]);

        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollmentB->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->scaleBasico->id,
            'final_average'     => 3.5,
            'approval_status'   => 'APPROVED',
            'ranking_position'  => 1,
            'periods_failed'    => 0,
            'is_failed'         => false,
        ]);

        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollmentB->id,
            'grading_scale_id' => $this->scaleBasico->id,
            'final_average'    => 3.5,
            'final_status'     => 'APPROVED',
            'ranking_position' => 1,
            'is_promoted'      => true,
            'failed_subjects'  => 0,
        ]);
    }

    /**
     * PARTE 3 — Flujo Normal:
     * Generación de boletín de período por sección aísla estrictamente por año académico.
     */
    public function test_normal_flow_section_period_report_cards_are_strictly_isolated_by_year(): void
    {
        // Act: Generar boletines de período para Sección 2026
        $results2026 = $this->reportCardService->generateForSection(
            $this->section2026->id,
            $this->period2026->id,
            ReportType::PERIOD,
            $this->adminUser
        );

        // Assert:
        // 1. Debe generar exactamente 1 boletín para la sección 2026
        $this->assertCount(1, $results2026);
        $this->assertEquals($this->enrollmentA->id, $results2026[0]->enrollment_id);

        // 2. Comprobar datos generados en ReportDataBuilder para estudiante A
        $builder = app(\App\Services\ReportDataBuilder::class);
        $dataA = $builder->buildReportData($this->enrollmentA, $this->period2026, ReportType::PERIOD);

        $this->assertEquals(2026, $dataA->academicYear->year);
        $this->assertEquals('10-A', $dataA->section->name);
        $this->assertEquals('Estudiante A (2026)', $dataA->student->full_name);
        $this->assertEquals(4.8, $dataA->summary->average);
        $this->assertEquals(4.8, $dataA->summary->group_average); // No se mezcló con 3.5 de 2027
        $this->assertEquals(1, $dataA->summary->ranking_position);
        $this->assertEquals(1, $dataA->summary->ranking_total);
        $this->assertEquals(1, $dataA->summary->total_students);

        // Act 2: Generar boletines para Sección 2027
        $results2027 = $this->reportCardService->generateForSection(
            $this->section2027->id,
            $this->period2027->id,
            ReportType::PERIOD,
            $this->adminUser
        );

        // Assert 2:
        $this->assertCount(1, $results2027);
        $this->assertEquals($this->enrollmentB->id, $results2027[0]->enrollment_id);

        $dataB = $builder->buildReportData($this->enrollmentB, $this->period2027, ReportType::PERIOD);
        $this->assertEquals(2027, $dataB->academicYear->year);
        $this->assertEquals('10-A', $dataB->section->name);
        $this->assertEquals('Estudiante B (2027)', $dataB->student->full_name);
        $this->assertEquals(3.5, $dataB->summary->average);
        $this->assertEquals(3.5, $dataB->summary->group_average); // No se mezcló con 4.8 de 2026
        $this->assertEquals(1, $dataB->summary->ranking_position);
    }

    /**
     * PARTE 3 — Flujo Normal:
     * Generación de boletín final por sección aísla estrictamente por año académico.
     */
    public function test_normal_flow_section_final_report_cards_are_strictly_isolated_by_year(): void
    {
        // Act: Generar boletines finales para Sección 2026
        $results2026 = $this->reportCardService->generateForSection(
            $this->section2026->id,
            null,
            ReportType::FINAL,
            $this->adminUser
        );

        $this->assertCount(1, $results2026);
        $this->assertEquals($this->enrollmentA->id, $results2026[0]->enrollment_id);

        $builder = app(\App\Services\ReportDataBuilder::class);
        $dataA = $builder->buildReportData($this->enrollmentA, null, ReportType::FINAL);

        $this->assertEquals(2026, $dataA->academicYear->year);
        $this->assertEquals(4.8, $dataA->summary->average);
        $this->assertEquals(4.8, $dataA->summary->group_average);
        $this->assertEquals(1, $dataA->summary->total_students);

        // Generar para Sección 2027
        $results2027 = $this->reportCardService->generateForSection(
            $this->section2027->id,
            null,
            ReportType::FINAL,
            $this->adminUser
        );

        $this->assertCount(1, $results2027);
        $this->assertEquals($this->enrollmentB->id, $results2027[0]->enrollment_id);

        $dataB = $builder->buildReportData($this->enrollmentB, null, ReportType::FINAL);
        $this->assertEquals(2027, $dataB->academicYear->year);
        $this->assertEquals(3.5, $dataB->summary->average);
        $this->assertEquals(3.5, $dataB->summary->group_average);
    }

    /**
     * PARTE 3 — Validación de Parámetros Cruzados:
     * El sistema rechaza combinar una sección o matrícula de 2026 con un período de 2027.
     */
    public function test_cross_year_period_and_section_or_enrollment_is_rejected(): void
    {
        // 1. Servicio: generar para sección 2026 con período 2027 debe lanzar ValidationException
        $this->expectException(ValidationException::class);
        $this->reportCardService->generateForSection(
            $this->section2026->id,
            $this->period2027->id,
            ReportType::PERIOD,
            $this->adminUser
        );
    }

    /**
     * PARTE 3 — Validación de Parámetros Cruzados para Estudiante Individual:
     */
    public function test_cross_year_period_and_student_is_rejected(): void
    {
        // Servicio: generar para matrícula 2026 con período 2027 debe lanzar ValidationException
        $this->expectException(ValidationException::class);
        $this->reportCardService->generateForStudent(
            $this->enrollmentA->id,
            $this->period2027->id,
            ReportType::PERIOD,
            false,
            $this->adminUser
        );
    }

    /**
     * PARTE 3 — Endpoints HTTP rechazan períodos de otro año con 422:
     */
    public function test_api_endpoints_reject_cross_year_requests_with_422(): void
    {
        $this->actingAs($this->adminUser);

        // 1. POST sectionPeriod con período de otro año
        $responseSection = $this->postJson(
            "/api/report-cards/section/{$this->section2026->id}/period/{$this->period2027->id}"
        );
        $responseSection->assertStatus(422);
        $responseSection->assertJsonValidationErrors(['period_id']);

        // 2. POST studentPeriod con período de otro año
        $responseStudent = $this->postJson(
            "/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->period2027->id}"
        );
        $responseStudent->assertStatus(422);
        $responseStudent->assertJsonValidationErrors(['period_id']);
    }

    /**
     * CASO INCONSISTENTE — Defensa en Profundidad:
     * Si un Enrollment tiene una inconsistencia forzada en base de datos:
     * (section_id = section2026 pero academic_year_id = year2027, status = ACTIVE)
     * Comprobar que dicho enrollment queda estrictamente EXCLUIDO de ReportCardService::generateForSection().
     */
    public function test_inconsistent_enrollment_is_strictly_excluded_from_generate_for_section(): void
    {
        // 1. Forzar en la base de datos un Enrollment inconsistente:
        // section_id = sección 2026, pero academic_year_id = 2027, status = ACTIVE
        $userStudentC = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'C (Corrupt)',
        ]);
        $studentC = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userStudentC->id,
            'document'       => 'DOC-C-CORRUPT',
            'is_active'      => true,
        ]);

        $corruptEnrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $studentC->id,
            'academic_year_id' => $this->year2027->id, // INCONSISTENTE: año 2027 asignado a sección de 2026
            'section_id'       => $this->section2026->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        // 2. Ejecutar ReportCardService::generateForSection() para PERÍODO de la Sección 2026
        $resultsPeriod = $this->reportCardService->generateForSection(
            $this->section2026->id,
            $this->period2026->id,
            ReportType::PERIOD,
            $this->adminUser
        );

        // Assert: El enrollment corrupto queda completamente excluido del lote de período
        $this->assertCount(1, $resultsPeriod);
        $this->assertEquals($this->enrollmentA->id, $resultsPeriod[0]->enrollment_id);
        $this->assertNotEquals($corruptEnrollment->id, $resultsPeriod[0]->enrollment_id);

        // 3. Ejecutar ReportCardService::generateForSection() para FINAL de la Sección 2026
        $resultsFinal = $this->reportCardService->generateForSection(
            $this->section2026->id,
            null,
            ReportType::FINAL,
            $this->adminUser
        );

        // Assert: En boletines finales también queda completamente excluido del lote
        $this->assertCount(1, $resultsFinal);
        $this->assertEquals($this->enrollmentA->id, $resultsFinal[0]->enrollment_id);
        $this->assertNotEquals($corruptEnrollment->id, $resultsFinal[0]->enrollment_id);

        // 4. Comportamiento en ranking:
        // A) Cuando StudentSummaryService se ejecuta con los enrollments filtrados de la sección (como lo hace generateForSection):
        $summaryService = app(StudentSummaryService::class);
        $enrollmentsFiltrados = Enrollment::where('section_id', $this->section2026->id)
            ->where('academic_year_id', $this->year2026->id)
            ->where('status', 'ACTIVE')
            ->get();
        $rankingsConContexto = $summaryService->calculateSectionPeriodRankings(
            $this->section2026->id,
            $this->period2026->id,
            ['enrollments' => $enrollmentsFiltrados]
        );
        $this->assertEquals(1, $rankingsConContexto[$this->enrollmentA->id]);

        // B) Con el hardening H-AÑO-04-B, si StudentSummaryService se ejecuta SIN contexto:
        // El fallback ahora aísla por el año lectivo de la sección, protegiendo el ranking legítimo
        $rankingsSinContexto = $summaryService->calculateSectionPeriodRankings(
            $this->section2026->id,
            $this->period2026->id
        );
        $this->assertEquals(1, $rankingsSinContexto[$this->enrollmentA->id]);
        $this->assertArrayNotHasKey($corruptEnrollment->id, $rankingsSinContexto);
    }

    /**
     * PARTE 5 — Ranking y Población:
     * Verificar que el ranking de período utiliza exclusivamente las matrículas y resultados
     * de la sección y año correctos, respetando Standard Competition Ranking (1, 1, 3).
     */
    public function test_ranking_population_is_strictly_contained_within_the_section_and_period(): void
    {
        // Agregamos un segundo estudiante a la Sección 2026 para probar el ranking
        $userStudentA2 = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'A2 (2026)',
        ]);
        $studentA2 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userStudentA2->id,
            'document'       => 'DOC-A2-2026',
            'is_active'      => true,
        ]);

        $enrollmentA2 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $studentA2->id,
            'academic_year_id' => $this->year2026->id,
            'section_id'       => $this->section2026->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollmentA2->id,
            'period_id'         => $this->period2026->id,
            'course_subject_id' => $this->courseSubjectMath->id,
            'grading_scale_id'  => $this->scaleBasico->id,
            'subject_average'   => 3.2,
            'approval_status'   => 'APPROVED',
        ]);

        $summaryService = app(StudentSummaryService::class);
        $rankings = $summaryService->calculateSectionPeriodRankings(
            $this->section2026->id,
            $this->period2026->id
        );

        // Estudiante A (4.8) -> Puesto 1
        // Estudiante A2 (3.2) -> Puesto 2
        // Estudiante B (2027) -> NO debe estar presente en los rankings de 2026
        $this->assertEquals(1, $rankings[$this->enrollmentA->id]);
        $this->assertEquals(2, $rankings[$enrollmentA2->id]);
        $this->assertArrayNotHasKey($this->enrollmentB->id, $rankings);
    }

    /**
     * H-AÑO-04-B: Verificación de Hardening en ruta individual / fallback.
     *
     * Demuestra:
     * - Caso 1: Con datos normales (2026 y 2027), los boletines individuales conservan Puesto 1 de 1 y Total 1.
     * - Caso 2: Ante una matrícula inconsistente (2027 en sección 2026), el boletín individual 2026
     *           mantiene estrictamente Puesto 1 de 1 y Total 1, y el PDF/API conserva el puesto intacto.
     * - Caso 3: La generación masiva se mantiene protegida.
     */
    public function test_individual_period_report_flow_is_strictly_hardened_against_inconsistent_enrollments(): void
    {
        $summaryService = app(StudentSummaryService::class);
        $dataBuilder = app(\App\Services\ReportDataBuilder::class);
        $this->actingAs($this->adminUser);

        // =========================================================================
        // CASO 1 — DATOS NORMALES (2026 vs 2027)
        // =========================================================================

        // 1.1 Boletín individual 2026 (Estudiante A, promedio 4.8):
        $responseA = $this->postJson(
            "/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->period2026->id}"
        );
        $responseA->assertStatus(200);

        $summaryA = $summaryService->make($this->enrollmentA, $this->period2026);
        $this->assertEquals(1, $summaryA->ranking_position);
        $this->assertEquals(1, $summaryA->ranking_total);
        $this->assertEquals(1, $summaryA->total_students);
        $this->assertEquals(4.8, $summaryA->average);

        $dtoA = $dataBuilder->buildReportData($this->enrollmentA, $this->period2026, ReportType::PERIOD);
        $this->assertEquals(1, $dtoA->summary->ranking_position);
        $this->assertEquals(1, $dtoA->summary->ranking_total);
        $this->assertEquals(1, $dtoA->summary->total_students);
        $htmlA = view('reports.report-card', ['data' => $dtoA])->render();
        $this->assertStringContainsString('Puesto del estudiante:</strong> 1 de', $htmlA);

        // 1.2 Boletín individual 2027 (Estudiante B, promedio 3.5):
        $responseB = $this->postJson(
            "/api/report-cards/student/{$this->enrollmentB->id}/period/{$this->period2027->id}"
        );
        $responseB->assertStatus(200);

        $summaryB = $summaryService->make($this->enrollmentB, $this->period2027);
        $this->assertEquals(1, $summaryB->ranking_position);
        $this->assertEquals(1, $summaryB->ranking_total);
        $this->assertEquals(1, $summaryB->total_students);
        $this->assertEquals(3.5, $summaryB->average);

        $dtoB = $dataBuilder->buildReportData($this->enrollmentB, $this->period2027, ReportType::PERIOD);
        $this->assertEquals(1, $dtoB->summary->ranking_position);
        $this->assertEquals(1, $dtoB->summary->ranking_total);
        $this->assertEquals(1, $dtoB->summary->total_students);
        $htmlB = view('reports.report-card', ['data' => $dtoB])->render();
        $this->assertStringContainsString('Puesto del estudiante:</strong> 1 de', $htmlB);

        // =========================================================================
        // CASO 2 — ENROLLMENT INCONSISTENTE FORZADO EN BD
        // =========================================================================
        // section_id = sección 2026, pero academic_year_id = año 2027, status = ACTIVE
        $userCorrupt = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Inconsistent',
            'last_name'      => 'Student',
        ]);
        $studentCorrupt = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $userCorrupt->id,
            'document'       => 'DOC-CORRUPT-STAGE2',
            'is_active'      => true,
        ]);
        $inconsistentEnrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $studentCorrupt->id,
            'academic_year_id' => $this->year2027->id, // AÑO 2027
            'section_id'       => $this->section2026->id, // SECCIÓN 2026
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        // 2.1 Verificación en StudentSummaryService directo (fallback sin contexto):
        $rankings = $summaryService->calculateSectionPeriodRankings(
            $this->section2026->id,
            $this->period2026->id
        );
        $this->assertArrayNotHasKey($inconsistentEnrollment->id, $rankings);
        $this->assertCount(1, $rankings);
        $this->assertEquals(1, $rankings[$this->enrollmentA->id]);

        $summaryAfterInconsistency = $summaryService->make($this->enrollmentA, $this->period2026);
        $this->assertEquals(1, $summaryAfterInconsistency->ranking_position);
        $this->assertEquals(1, $summaryAfterInconsistency->ranking_total);
        $this->assertEquals(1, $summaryAfterInconsistency->total_students); // Total aislado = 1
        $this->assertEquals(4.8, $summaryAfterInconsistency->average);

        // 2.2 Verificación a través del Endpoint HTTP individual:
        $responseIndividual = $this->postJson(
            "/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->period2026->id}"
        );
        $responseIndividual->assertStatus(200);

        // 2.3 Verificación en DTO y PDF generado:
        $dtoHardened = $dataBuilder->buildReportData($this->enrollmentA, $this->period2026, ReportType::PERIOD);
        $this->assertEquals(1, $dtoHardened->summary->ranking_position);
        $this->assertEquals(1, $dtoHardened->summary->ranking_total);
        $this->assertEquals(1, $dtoHardened->summary->total_students);

        $htmlHardened = view('reports.report-card', ['data' => $dtoHardened])->render();
        // El puesto del estudiante se CONSERVA intacto en el PDF:
        $this->assertStringContainsString('Puesto del estudiante:</strong> 1 de', $htmlHardened);

        // =========================================================================
        // CASO 3 — GENERACIÓN MASIVA (sectionPeriod)
        // =========================================================================
        $sectionResponse = $this->postJson(
            "/api/report-cards/section/{$this->section2026->id}/period/{$this->period2026->id}"
        );
        $sectionResponse->assertStatus(200);
        $sectionResponse->assertJson(['count' => 1]); // Excluye la matrícula corrupta
    }
}

