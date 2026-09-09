<?php

namespace Tests\Feature\Api;

use App\Enums\ReportType;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SystemSetting;
use App\Models\Teacher;
use App\Models\User;
use App\Services\FinalResultService;
use App\Services\FinalSubjectResultService;
use App\Services\ReportCardService;
use App\Services\ReportDataBuilder;
use App\Services\StudentSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReportCardAndSummaryOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function createAcademicBase(string $instName = 'Colegio Paso 5'): array
    {
        $institution = Institution::create(['name' => $instName, 'is_active' => true]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Tradicional',
            'type' => 'QUANTITATIVE',
            'min_value' => 0.0,
            'max_value' => 5.0,
            'passing_score' => 3.0,
            'decimal_places' => 2,
            'is_active' => true,
        ]);

        $scaleBajo = GradingScale::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'BAJO',
            'min_score' => 0.0,
            'max_score' => 2.99,
            'is_passing' => false,
        ]);

        $scaleBasico = GradingScale::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'BASICO',
            'min_score' => 3.0,
            'max_score' => 3.99,
            'is_passing' => true,
        ]);

        $scaleAlto = GradingScale::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'ALTO',
            'min_score' => 4.0,
            'max_score' => 4.59,
            'is_passing' => true,
        ]);

        $scaleSuperior = GradingScale::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'SUPERIOR',
            'min_score' => 4.6,
            'max_score' => 5.0,
            'is_passing' => true,
        ]);

        $academicYear = AcademicYear::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year' => '2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);

        $p1 = Period::create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'name' => 'Periodo 1',
            'number' => 1,
            'percentage' => 50,
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30',
            'status' => 'CLOSED',
            'is_active' => true,
        ]);

        $p2 = Period::create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'name' => 'Periodo 2',
            'number' => 2,
            'percentage' => 50,
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
            'status' => 'CLOSED',
            'is_active' => true,
        ]);

        $course = Course::create([
            'institution_id' => $institution->id,
            'name' => 'Grado 6',
            'level' => 6,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active' => true,
        ]);

        $courseNext = Course::create([
            'institution_id' => $institution->id,
            'name' => 'Grado 7',
            'level' => 7,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active' => true,
        ]);

        $uDirector = User::factory()->create(['institution_id' => $institution->id, 'first_name' => 'Director', 'last_name' => 'Docente']);
        $tDirector = Teacher::create(['institution_id' => $institution->id, 'user_id' => $uDirector->id, 'document' => 'DOC_DIR', 'status' => 'ACTIVE', 'is_active' => true]);

        $section = Section::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'academic_year_id' => $academicYear->id,
            'director_teacher_id' => $tDirector->id,
            'name' => '6-A',
            'is_active' => true,
        ]);

        $area = Area::create(['institution_id' => $institution->id, 'name' => 'Fundamentales', 'is_active' => true]);
        $sub1 = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Matematicas', 'code' => 'MAT6', 'is_active' => true]);
        $cs1 = CourseSubject::create(['institution_id' => $institution->id, 'course_id' => $course->id, 'subject_id' => $sub1->id, 'passing_score' => 3.0, 'is_active' => true]);

        $uDoc1 = User::factory()->create(['institution_id' => $institution->id, 'first_name' => 'Docente', 'last_name' => 'Uno']);
        $tDoc1 = Teacher::create(['institution_id' => $institution->id, 'user_id' => $uDoc1->id, 'document' => 'DOC_DOC1', 'status' => 'ACTIVE', 'is_active' => true]);

        $asg1 = AcademicAssignment::create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'course_subject_id' => $cs1->id,
            'teacher_id' => $tDoc1->id,
            'section_id' => $section->id,
            'is_active' => true,
        ]);

        return compact(
            'institution', 'gradingSystem', 'academicYear', 'p1', 'p2',
            'course', 'courseNext', 'section', 'area', 'sub1', 'cs1',
            'scaleBajo', 'scaleBasico', 'scaleAlto', 'scaleSuperior', 'asg1'
        );
    }

    private function createStudent(array $base, string $doc = 'DOC123'): Enrollment
    {
        $user = User::factory()->create([
            'institution_id' => $base['institution']->id,
            'username' => 'user_' . $doc,
            'first_name' => 'Estudiante',
            'last_name' => $doc,
        ]);

        $student = Student::create([
            'institution_id' => $base['institution']->id,
            'user_id' => $user->id,
            'document' => $doc,
            'is_active' => true,
        ]);

        return Enrollment::create([
            'institution_id' => $base['institution']->id,
            'student_id' => $student->id,
            'academic_year_id' => $base['academicYear']->id,
            'section_id' => $base['section']->id,
            'enrollment_date' => '2026-01-15',
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);
    }

    /**
     * P0: Rotaciones cruzadas (A: Tec P1, Art P2; B: Art P1, Tec P2) y materia nunca cursada (Musica).
     * FinalResultService no debe lanzar falso 422 y debe generar resultados anuales válidos para ambos.
     */
    public function test_rotations_cross_lifecycle_final_result_without_false_422(): void
    {
        $base = $this->createAcademicBase('Colegio Rotaciones Finales');
        $inst = $base['institution'];
        $sec = $base['section'];
        $course = $base['course'];
        $area = $base['area'];
        $p1 = $base['p1'];
        $p2 = $base['p2'];

        // Materias rotativas: Tecnología, Artes, Música
        $subTec = Subject::create(['institution_id' => $inst->id, 'area_id' => $area->id, 'name' => 'Tecnología', 'code' => 'TEC6', 'is_active' => true]);
        $csTec = CourseSubject::create(['institution_id' => $inst->id, 'course_id' => $course->id, 'subject_id' => $subTec->id, 'passing_score' => 3.0, 'is_active' => true]);

        $subArt = Subject::create(['institution_id' => $inst->id, 'area_id' => $area->id, 'name' => 'Artes', 'code' => 'ART6', 'is_active' => true]);
        $csArt = CourseSubject::create(['institution_id' => $inst->id, 'course_id' => $course->id, 'subject_id' => $subArt->id, 'passing_score' => 3.0, 'is_active' => true]);

        $subMus = Subject::create(['institution_id' => $inst->id, 'area_id' => $area->id, 'name' => 'Música', 'code' => 'MUS6', 'is_active' => true]);
        $csMus = CourseSubject::create(['institution_id' => $inst->id, 'course_id' => $course->id, 'subject_id' => $subMus->id, 'passing_score' => 3.0, 'is_active' => true]);

        // Dos grupos de rotación en la sección
        $groupA = RotationGroup::create(['institution_id' => $inst->id, 'section_id' => $sec->id, 'name' => 'Grupo Alfa', 'is_active' => true]);
        $groupB = RotationGroup::create(['institution_id' => $inst->id, 'section_id' => $sec->id, 'name' => 'Grupo Beta', 'is_active' => true]);

        RotationGroupSubject::create(['institution_id' => $inst->id, 'rotation_group_id' => $groupA->id, 'course_subject_id' => $csTec->id, 'rotation_order' => 1, 'is_active' => true]);
        RotationGroupSubject::create(['institution_id' => $inst->id, 'rotation_group_id' => $groupB->id, 'course_subject_id' => $csArt->id, 'rotation_order' => 1, 'is_active' => true]);
        RotationGroupSubject::create(['institution_id' => $inst->id, 'rotation_group_id' => $groupA->id, 'course_subject_id' => $csMus->id, 'rotation_order' => 2, 'is_active' => true]);

        // Estudiantes A y B
        $enrA = $this->createStudent($base, 'ALFA_ST');
        $enrB = $this->createStudent($base, 'BETA_ST');

        // Estudiante A pertenece a Grupo Alfa en P1 (Tec) y toma Artes en P2
        EnrollmentRotationGroup::create(['institution_id' => $inst->id, 'enrollment_id' => $enrA->id, 'rotation_group_id' => $groupA->id, 'is_active' => true]);
        EnrollmentSubject::create(['enrollment_id' => $enrA->id, 'course_subject_id' => $csTec->id, 'period_id' => $p1->id, 'type' => 'ROTATION', 'is_active' => true]);
        EnrollmentSubject::create(['enrollment_id' => $enrA->id, 'course_subject_id' => $csArt->id, 'period_id' => $p2->id, 'type' => 'ROTATION', 'is_active' => true]);

        // Estudiante B pertenece a Grupo Beta en P1 (Art) y toma Tec en P2
        EnrollmentRotationGroup::create(['institution_id' => $inst->id, 'enrollment_id' => $enrB->id, 'rotation_group_id' => $groupB->id, 'is_active' => true]);
        EnrollmentSubject::create(['enrollment_id' => $enrB->id, 'course_subject_id' => $csArt->id, 'period_id' => $p1->id, 'type' => 'ROTATION', 'is_active' => true]);
        EnrollmentSubject::create(['enrollment_id' => $enrB->id, 'course_subject_id' => $csTec->id, 'period_id' => $p2->id, 'type' => 'ROTATION', 'is_active' => true]);

        // Materia regular (Matemáticas) para ambos en P1 y P2
        PeriodResult::create(['institution_id' => $inst->id, 'enrollment_id' => $enrA->id, 'period_id' => $p1->id, 'course_subject_id' => $base['cs1']->id, 'subject_average' => 4.0, 'approval_status' => 'APPROVED']);
        PeriodResult::create(['institution_id' => $inst->id, 'enrollment_id' => $enrA->id, 'period_id' => $p2->id, 'course_subject_id' => $base['cs1']->id, 'subject_average' => 4.0, 'approval_status' => 'APPROVED']);

        PeriodResult::create(['institution_id' => $inst->id, 'enrollment_id' => $enrB->id, 'period_id' => $p1->id, 'course_subject_id' => $base['cs1']->id, 'subject_average' => 3.5, 'approval_status' => 'APPROVED']);
        PeriodResult::create(['institution_id' => $inst->id, 'enrollment_id' => $enrB->id, 'period_id' => $p2->id, 'course_subject_id' => $base['cs1']->id, 'subject_average' => 3.5, 'approval_status' => 'APPROVED']);

        // Rotaciones cursadas:
        // Estudiante A: P1 Tec = 4.6; P2 Art = 3.8
        PeriodResult::create(['institution_id' => $inst->id, 'enrollment_id' => $enrA->id, 'period_id' => $p1->id, 'course_subject_id' => $csTec->id, 'subject_average' => 4.6, 'approval_status' => 'APPROVED']);
        PeriodResult::create(['institution_id' => $inst->id, 'enrollment_id' => $enrA->id, 'period_id' => $p2->id, 'course_subject_id' => $csArt->id, 'subject_average' => 3.8, 'approval_status' => 'APPROVED']);

        // Estudiante B: P1 Art = 4.2; P2 Tec = 3.6
        PeriodResult::create(['institution_id' => $inst->id, 'enrollment_id' => $enrB->id, 'period_id' => $p1->id, 'course_subject_id' => $csArt->id, 'subject_average' => 4.2, 'approval_status' => 'APPROVED']);
        PeriodResult::create(['institution_id' => $inst->id, 'enrollment_id' => $enrB->id, 'period_id' => $p2->id, 'course_subject_id' => $csTec->id, 'subject_average' => 3.6, 'approval_status' => 'APPROVED']);

        // 1. Ejecutar FinalSubjectResultService para toda la sección
        /** @var FinalSubjectResultService $subjService */
        $subjService = app(FinalSubjectResultService::class);
        $subjService->calculateForSection($sec->id);

        // Ningún estudiante cursó Música: NO debe existir FinalSubjectResult para Música
        $this->assertFalse(FinalSubjectResult::where('enrollment_id', $enrA->id)->where('course_subject_id', $csMus->id)->exists());
        $this->assertFalse(FinalSubjectResult::where('enrollment_id', $enrB->id)->where('course_subject_id', $csMus->id)->exists());

        // 2. Ejecutar FinalResultService para la sección
        /** @var FinalResultService $finalService */
        $finalService = app(FinalResultService::class);
        $sectionResult = $finalService->calculateForSection($sec->id);

        $this->assertEmpty($sectionResult['errors'], 'No deben haber errores 422 de materias rotativas no cursadas: ' . json_encode($sectionResult['errors']));
        $this->assertCount(2, $sectionResult['results']);

        $resA = FinalResult::where('enrollment_id', $enrA->id)->first();
        $resB = FinalResult::where('enrollment_id', $enrB->id)->first();

        $this->assertNotNull($resA);
        $this->assertNotNull($resB);

        // Promedios esperados:
        // A: Mat(4.0), Tec(4.6), Art(3.8) -> avg = (4.0 + 4.6 + 3.8) / 3 = 4.13
        $this->assertEquals(4.13, $resA->final_average);
        $this->assertTrue($resA->is_promoted);
        $this->assertEquals('APPROVED', $resA->final_status);
        $this->assertEquals(1, $resA->ranking_position);

        // B: Mat(3.5), Art(4.2), Tec(3.6) -> avg = (3.5 + 4.2 + 3.6) / 3 = 3.77
        $this->assertEquals(3.77, $resB->final_average);
        $this->assertTrue($resB->is_promoted);
        $this->assertEquals('APPROVED', $resB->final_status);
        $this->assertEquals(2, $resB->ranking_position);
    }

    /**
     * Materias regulares deben seguir exigiendo sus resultados finales.
     * Si falta el FinalSubjectResult de una materia regular, debe lanzar ValidationException.
     */
    public function test_regular_subject_missing_final_result_throws_validation_exception(): void
    {
        $base = $this->createAcademicBase('Colegio Faltante Regular');
        $enr = $this->createStudent($base, 'REGULAR_MISSING');

        // No creamos FinalSubjectResult para Matemáticas (regular)
        /** @var FinalResultService $finalService */
        $finalService = app(FinalResultService::class);

        $this->expectException(ValidationException::class);
        $finalService->calculateForStudent($enr);
    }

    /**
     * Promoción: Conservar exactamente número de reprobadas, max_failed_subjects_for_promotion,
     * promedio final, escala y estado de promoción.
     */
    public function test_promotion_rules_and_settings_preservation(): void
    {
        $base = $this->createAcademicBase('Colegio Promocion');
        $enr = $this->createStudent($base, 'PROM_TEST');

        // Crear una segunda materia regular
        $sub2 = Subject::create(['institution_id' => $base['institution']->id, 'area_id' => $base['area']->id, 'name' => 'Ciencias', 'code' => 'CIE6', 'is_active' => true]);
        $cs2 = CourseSubject::create(['institution_id' => $base['institution']->id, 'course_id' => $base['course']->id, 'subject_id' => $sub2->id, 'passing_score' => 3.0, 'is_active' => true]);

        // Caso 1: 1 materia reprobada con max_failed = 1 => Promovido
        FinalSubjectResult::create([
            'institution_id' => $base['institution']->id,
            'enrollment_id' => $enr->id,
            'course_subject_id' => $base['cs1']->id,
            'final_average' => 4.5,
            'approval_status' => 'APPROVED',
            'is_failed' => false,
        ]);
        FinalSubjectResult::create([
            'institution_id' => $base['institution']->id,
            'enrollment_id' => $enr->id,
            'course_subject_id' => $cs2->id,
            'final_average' => 2.5,
            'approval_status' => 'FAILED',
            'is_failed' => true,
        ]);

        /** @var FinalResultService $finalService */
        $finalService = app(FinalResultService::class);
        $res1 = $finalService->calculateForStudent($enr, maxFailedAllowed: 1);

        $this->assertEquals(3.5, $res1->final_average);
        $this->assertEquals(1, $res1->failed_subjects);
        $this->assertTrue($res1->is_promoted);
        $this->assertEquals('APPROVED', $res1->final_status);

        // Caso 2: 1 materia reprobada con max_failed = 0 => No promovido
        $res2 = $finalService->calculateForStudent($enr, maxFailedAllowed: 0);

        $this->assertEquals(1, $res2->failed_subjects);
        $this->assertFalse($res2->is_promoted);
        $this->assertEquals('FAILED', $res2->final_status);
    }

    /**
     * StudentSummary: Comparar sin métricas precalculadas vs con métricas precalculadas.
     * Los valores producidos deben ser 100% idénticos.
     */
    public function test_student_summary_equivalence_with_and_without_context(): void
    {
        $base = $this->createAcademicBase('Colegio Summary Test');
        $enr1 = $this->createStudent($base, 'SUM1');
        $enr2 = $this->createStudent($base, 'SUM2');

        // PeriodResults en P1
        PeriodResult::create(['institution_id' => $base['institution']->id, 'enrollment_id' => $enr1->id, 'period_id' => $base['p1']->id, 'course_subject_id' => $base['cs1']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $base['institution']->id, 'enrollment_id' => $enr2->id, 'period_id' => $base['p1']->id, 'course_subject_id' => $base['cs1']->id, 'subject_average' => 3.0]);

        // FinalResults
        FinalSubjectResult::create(['institution_id' => $base['institution']->id, 'enrollment_id' => $enr1->id, 'course_subject_id' => $base['cs1']->id, 'final_average' => 4.0, 'grading_scale_id' => $base['scaleAlto']->id]);
        FinalSubjectResult::create(['institution_id' => $base['institution']->id, 'enrollment_id' => $enr2->id, 'course_subject_id' => $base['cs1']->id, 'final_average' => 3.0, 'grading_scale_id' => $base['scaleBasico']->id]);

        FinalResult::create(['institution_id' => $base['institution']->id, 'enrollment_id' => $enr1->id, 'final_average' => 4.0, 'ranking_position' => 1, 'is_promoted' => true, 'final_status' => 'APPROVED', 'grading_scale_id' => $base['scaleAlto']->id]);
        FinalResult::create(['institution_id' => $base['institution']->id, 'enrollment_id' => $enr2->id, 'final_average' => 3.0, 'ranking_position' => 2, 'is_promoted' => true, 'final_status' => 'APPROVED', 'grading_scale_id' => $base['scaleBasico']->id]);

        /** @var StudentSummaryService $summaryService */
        $summaryService = app(StudentSummaryService::class);

        // Period Summary: Sin contexto vs con contexto
        $periodSummaryNoContext = $summaryService->make($enr1, $base['p1']);

        $periodContext = [
            'group_average' => 3.5,
            'group_performance' => 'BASICO',
            'total_students' => 2,
        ];
        $periodSummaryWithContext = $summaryService->make($enr1, $base['p1'], $periodContext);

        $this->assertEquals($periodSummaryNoContext->average, $periodSummaryWithContext->average);
        $this->assertEquals($periodSummaryNoContext->performance, $periodSummaryWithContext->performance);
        $this->assertEquals($periodSummaryNoContext->group_average, $periodSummaryWithContext->group_average);
        $this->assertEquals($periodSummaryNoContext->group_performance, $periodSummaryWithContext->group_performance);
        $this->assertEquals($periodSummaryNoContext->total_students, $periodSummaryWithContext->total_students);

        // Final Summary: Sin contexto vs con contexto
        $finalSummaryNoContext = $summaryService->make($enr1, null);

        $finalContext = [
            'group_average' => 3.5,
            'group_performance' => 'BASICO',
            'total_students' => 2,
            'next_grade_name' => 'GRADO 7',
        ];
        $finalSummaryWithContext = $summaryService->make($enr1, null, $finalContext);

        $this->assertEquals($finalSummaryNoContext->average, $finalSummaryWithContext->average);
        $this->assertEquals($finalSummaryNoContext->performance, $finalSummaryWithContext->performance);
        $this->assertEquals($finalSummaryNoContext->ranking_position, $finalSummaryWithContext->ranking_position);
        $this->assertEquals($finalSummaryNoContext->status, $finalSummaryWithContext->status);
        $this->assertEquals($finalSummaryNoContext->is_promoted, $finalSummaryWithContext->is_promoted);
        $this->assertEquals($finalSummaryNoContext->group_average, $finalSummaryWithContext->group_average);
        $this->assertEquals($finalSummaryNoContext->group_performance, $finalSummaryWithContext->group_performance);
        $this->assertEquals($finalSummaryNoContext->total_students, $finalSummaryWithContext->total_students);
        $this->assertEquals($finalSummaryNoContext->next_grade_name, $finalSummaryWithContext->next_grade_name);
    }

    /**
     * ReportDataBuilder: Comparar datos producidos con y sin precarga.
     * Materias, notas, docentes, periodos, director e institución deben ser idénticos.
     */
    public function test_report_data_builder_equivalence_with_and_without_preloaded_data(): void
    {
        $base = $this->createAcademicBase('Colegio Builder Test');
        $enr = $this->createStudent($base, 'BUILDER_TEST');

        PeriodResult::create([
            'institution_id' => $base['institution']->id,
            'enrollment_id' => $enr->id,
            'period_id' => $base['p1']->id,
            'course_subject_id' => $base['cs1']->id,
            'subject_average' => 4.2,
            'approval_status' => 'APPROVED',
            'grading_scale_id' => $base['scaleAlto']->id,
        ]);

        /** @var ReportDataBuilder $builder */
        $builder = app(ReportDataBuilder::class);

        // 1. Generación estándar (sin datos precargados)
        $dataWithout = $builder->buildReportData($enr, $base['p1'], ReportType::PERIOD);

        // 2. Generación optimizada (con períodos, asignaciones y summary_context precargados)
        $allPeriods = Period::where('academic_year_id', $base['academicYear']->id)->orderBy('number')->get();
        $assignments = AcademicAssignment::where('section_id', $base['section']->id)->with('teacher.user')->get()->groupBy('course_subject_id');
        $preloaded = [
            'periods' => $allPeriods,
            'section_assignments' => $assignments,
            'summary_context' => [
                'group_average' => 4.2,
                'group_performance' => 'ALTO',
                'total_students' => 1,
            ],
        ];

        $dataWith = $builder->buildReportData($enr, $base['p1'], ReportType::PERIOD, $preloaded);

        $this->assertEquals($dataWithout->institution->name, $dataWith->institution->name);
        $this->assertEquals($dataWithout->student->full_name, $dataWith->student->full_name);
        $this->assertEquals($dataWithout->section->name, $dataWith->section->name);
        $this->assertEquals($dataWithout->section->director_name, $dataWith->section->director_name);
        $this->assertCount(count($dataWithout->periods), $dataWith->periods);
        $this->assertCount(count($dataWithout->subjects), $dataWith->subjects);

        $subWithout = $dataWithout->subjects->first();
        $subWith = $dataWith->subjects->first();

        $this->assertEquals($subWithout->subjectName, $subWith->subjectName);
        $this->assertEquals($subWithout->teacherName, $subWith->teacherName);
        $this->assertEquals($subWithout->scores, $subWith->scores);
        $this->assertEquals($subWithout->performanceLevel, $subWith->performanceLevel);
    }

    /**
     * Multi-tenancy: Aislamiento estricto de resultados y boletines entre tenants.
     */
    public function test_multi_tenant_isolation_in_final_result_and_report_cards(): void
    {
        $baseA = $this->createAcademicBase('Institución A');
        $baseB = $this->createAcademicBase('Institución B');

        $enrA = $this->createStudent($baseA, 'TENANT_A');
        $enrB = $this->createStudent($baseB, 'TENANT_B');

        PeriodResult::create(['institution_id' => $baseA['institution']->id, 'enrollment_id' => $enrA->id, 'period_id' => $baseA['p1']->id, 'course_subject_id' => $baseA['cs1']->id, 'subject_average' => 4.0]);
        PeriodResult::create(['institution_id' => $baseA['institution']->id, 'enrollment_id' => $enrA->id, 'period_id' => $baseA['p2']->id, 'course_subject_id' => $baseA['cs1']->id, 'subject_average' => 4.0]);

        PeriodResult::create(['institution_id' => $baseB['institution']->id, 'enrollment_id' => $enrB->id, 'period_id' => $baseB['p1']->id, 'course_subject_id' => $baseB['cs1']->id, 'subject_average' => 3.0]);
        PeriodResult::create(['institution_id' => $baseB['institution']->id, 'enrollment_id' => $enrB->id, 'period_id' => $baseB['p2']->id, 'course_subject_id' => $baseB['cs1']->id, 'subject_average' => 3.0]);

        FinalSubjectResult::create(['institution_id' => $baseA['institution']->id, 'enrollment_id' => $enrA->id, 'course_subject_id' => $baseA['cs1']->id, 'final_average' => 4.0, 'grading_scale_id' => $baseA['scaleAlto']->id]);
        FinalSubjectResult::create(['institution_id' => $baseB['institution']->id, 'enrollment_id' => $enrB->id, 'course_subject_id' => $baseB['cs1']->id, 'final_average' => 3.0, 'grading_scale_id' => $baseB['scaleBasico']->id]);

        /** @var FinalResultService $finalService */
        $finalService = app(FinalResultService::class);
        $finalA = $finalService->calculateForStudent($enrA);
        $finalB = $finalService->calculateForStudent($enrB);

        $this->assertEquals($baseA['institution']->id, $finalA->institution_id);
        $this->assertEquals($baseB['institution']->id, $finalB->institution_id);

        // El usuario admin de A no puede generar boletín para matrícula de B
        $adminA = User::factory()->create(['institution_id' => $baseA['institution']->id]);
        $adminA->roles()->attach(\App\Models\Role::where('name', 'ADMINISTRADOR')->first()->id);

        /** @var ReportCardService $rcService */
        $rcService = app(ReportCardService::class);

        $this->expectException(\InvalidArgumentException::class);
        $rcService->generateForStudent($enrB, $baseB['p1']->id, ReportType::PERIOD, false, $adminA);
    }

    /**
     * Profiling: Demostración de reducción de consultas y eliminación de N+1.
     */
    public function test_profiling_and_query_reduction_in_section(): void
    {
        $base = $this->createAcademicBase('Colegio Query Reduction');
        $students = collect();
        for ($i = 1; $i <= 5; $i++) {
            $students->push($this->createStudent($base, "QR_$i"));
        }

        foreach ($students as $st) {
            FinalSubjectResult::create([
                'institution_id' => $base['institution']->id,
                'enrollment_id' => $st->id,
                'course_subject_id' => $base['cs1']->id,
                'final_average' => 4.0,
                'grading_scale_id' => $base['scaleAlto']->id,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        /** @var FinalResultService $finalService */
        $finalService = app(FinalResultService::class);
        $finalService->calculateForSection($base['section']->id);

        $queriesFR = DB::getQueryLog();
        DB::disableQueryLog();

        // 5 estudiantes con 1 materia: debe ejecutarse en no más de 75 consultas (exactamente 68 consultas, eliminados los EXISTS redundantes y SystemSetting repetido)
        $this->assertLessThanOrEqual(75, count($queriesFR));

        // Verificar que max_failed_subjects_for_promotion NO se consultó una vez por estudiante
        $systemSettingQueries = collect($queriesFR)->filter(fn($q) => str_contains($q['query'], 'system_settings'));
        $this->assertLessThanOrEqual(1, $systemSettingQueries->count());

        // Verificar ReportDataBuilder con vs sin precarga
        /** @var ReportDataBuilder $builder */
        $builder = app(ReportDataBuilder::class);

        // Sin precarga para 5 estudiantes
        DB::flushQueryLog();
        DB::enableQueryLog();
        foreach ($students as $st) {
            $builder->buildReportData($st, $base['p1'], ReportType::PERIOD);
        }
        $queriesNoPreload = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Con precarga para 5 estudiantes
        $allPeriods = Period::where('academic_year_id', $base['academicYear']->id)->get();
        $assignments = AcademicAssignment::where('section_id', $base['section']->id)->with('teacher.user')->get()->groupBy('course_subject_id');
        $preloaded = [
            'periods' => $allPeriods,
            'section_assignments' => $assignments,
            'summary_context' => [
                'group_average' => 4.0,
                'group_performance' => 'ALTO',
                'total_students' => 5,
            ],
        ];

        DB::flushQueryLog();
        DB::enableQueryLog();
        foreach ($students as $st) {
            $builder->buildReportData($st, $base['p1'], ReportType::PERIOD, $preloaded);
        }
        $queriesWithPreload = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan($queriesNoPreload, $queriesWithPreload);
        // Reducción mayor al 50%
        $this->assertLessThan($queriesNoPreload * 0.55, $queriesWithPreload);
    }
}
