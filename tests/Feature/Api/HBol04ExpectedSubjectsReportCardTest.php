<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\User;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Course;
use App\Models\Section;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Enrollment;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\AcademicAssignment;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\PeriodResult;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\EnrollmentRotationGroup;
use App\Enums\ReportType;
use App\Services\ReportDataBuilder;
use App\Services\ReportCardService;
use App\Services\Academic\RotationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HBol04ExpectedSubjectsReportCardTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected GradingSystem $gradingSystem;
    protected GradingScale $gradingScale;
    protected AcademicYear $academicYear;
    protected Period $period1;
    protected Period $period2;
    protected Course $course;
    protected Section $section;
    protected Area $area;
    protected Teacher $teacher;
    protected User $teacherUser;
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'IE H-BOL-04 Validation',
            'city'      => 'Santander de Quilichao',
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
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Básico',
            'min_score'         => 3.0,
            'max_score'         => 5.0,
            'order'             => 1,
            'is_passing'        => true,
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

        $this->period1 = Period::create([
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

        $this->period2 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Segundo Período',
            'number'           => 2,
            'percentage'       => 25,
            'start_date'       => '2026-05-01',
            'end_date'         => '2026-07-31',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9A',
            'shift'            => 'MORNING',
            'is_active'        => true,
        ]);

        $this->area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Área Académica',
            'is_active'      => true,
        ]);

        $this->teacherUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Profesor',
            'last_name'      => 'Guillermo',
            'is_active'      => true,
        ]);

        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->teacherUser->id,
            'document'       => '88889999',
            'is_active'      => true,
        ]);

        $this->adminUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'is_active'      => true,
        ]);
        $this->adminUser->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);
    }

    protected function createStudentEnrollment(string $name, string $doc, string $date = '2026-02-01'): Enrollment
    {
        $u = User::factory()->create(['institution_id' => $this->institution->id, 'first_name' => $name]);
        $st = Student::create(['institution_id' => $this->institution->id, 'user_id' => $u->id, 'document' => $doc, 'is_active' => true]);
        return Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $st->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => $date,
            'is_active'        => true,
        ]);
    }

    protected function createCourseSubject(string $name, string $code): CourseSubject
    {
        $subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->area->id,
            'name'           => $name,
            'code'           => $code,
            'is_active'      => true,
        ]);

        return CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subject->id,
            'is_required'    => true,
            'is_active'      => true,
        ]);
    }

    protected function createAssignment(CourseSubject $cs, ?int $rotationGroupId = null): AcademicAssignment
    {
        return AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->academicYear->id,
            'course_subject_id' => $cs->id,
            'section_id'        => $this->section->id,
            'teacher_id'        => $this->teacher->id,
            'rotation_group_id' => $rotationGroupId,
            'is_active'         => true,
        ]);
    }

    /**
     * TEST 1: Materia regular sin resultado:
     * La materia aparece en los datos del boletín y en el HTML renderizado, con nota '-' y sin valor numérico artificial.
     */
    public function test_regular_subject_without_result_appears_in_report_card_with_dash(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csSpanish = $this->createCourseSubject('Español', 'ESP9');

        $this->createAssignment($csMath);
        $this->createAssignment($csSpanish);

        $enr = $this->createStudentEnrollment('Estudiante Uno', 'DOC101');

        // Solo Matemáticas tiene PeriodResult en P1
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $csMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($enr, $this->period1, ReportType::PERIOD);

        $this->assertCount(2, $data->subjects, 'Deben aparecer ambas materias regulares en el boletín');

        $mathRow = collect($data->subjects)->firstWhere('subjectName', 'Matemáticas');
        $spanishRow = collect($data->subjects)->firstWhere('subjectName', 'Español');

        $this->assertNotNull($mathRow);
        $this->assertNotNull($spanishRow);

        // Matemáticas tiene nota real 4.0
        $this->assertEquals(4.0, $mathRow->scores[$this->period1->id]);

        // Español no tiene nota calculada: no debe contener clave para P1
        $this->assertArrayNotHasKey($this->period1->id, $spanishRow->scores);
        $this->assertNull($spanishRow->finalScore);
        $this->assertNull($spanishRow->performanceLevel);
        $this->assertEquals('Profesor Guillermo', $spanishRow->teacherName);

        // Renderizado en HTML: debe mostrar guion '-' y el nombre del docente
        $html = view('reports.report-card', ['data' => $data])->render();
        $this->assertStringContainsString('Matemáticas', $html);
        $this->assertStringContainsString('Español', $html);
        $this->assertStringContainsString('4.0', $html);
        $this->assertStringContainsString('-', $html);
        $this->assertStringNotContainsString('0.0', $html);
    }

    /**
     * TEST 2: Materia de rotación sin resultado:
     * Aparece si corresponde a la matrícula en ese período.
     */
    public function test_rotation_subject_without_result_appears_if_assigned_in_period(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csTech = $this->createCourseSubject('Tecnología', 'TEC9');

        $this->createAssignment($csMath);

        $rotGroup = RotationGroup::create([
            'institution_id'   => $this->institution->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Grupo Rotación 1',
            'is_active'        => true,
        ]);

        RotationGroupSubject::create([
            'rotation_group_id' => $rotGroup->id,
            'course_subject_id' => $csTech->id,
            'is_active'         => true,
        ]);

        $this->createAssignment($csTech, $rotGroup->id);

        $enr = $this->createStudentEnrollment('Estudiante Rotación', 'DOC102');

        EnrollmentRotationGroup::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'rotation_group_id' => $rotGroup->id,
            'is_active'         => true,
        ]);

        // Aplicar rotación en P1
        app(RotationService::class)->applyRotation($rotGroup->id, $this->period1->id, $csTech->id);

        // Solo Matemáticas tiene nota, Tecnología aún no tiene nota en P1
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $csMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 3.5,
            'approval_status'   => 'APPROVED',
        ]);

        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($enr, $this->period1, ReportType::PERIOD);

        $techRow = collect($data->subjects)->firstWhere('subjectName', 'Tecnología');
        $this->assertNotNull($techRow, 'La materia de rotación asignada en P1 debe aparecer en el boletín de P1');
        $this->assertArrayNotHasKey($this->period1->id, $techRow->scores);
    }

    /**
     * TEST 3: Rotación de otro período:
     * No aparece en el boletín del período consultado.
     */
    public function test_rotation_of_different_period_does_not_appear_in_current_period(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csArt = $this->createCourseSubject('Artes', 'ART9');

        $this->createAssignment($csMath);

        $rotGroup = RotationGroup::create([
            'institution_id'   => $this->institution->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Grupo Rotación Artes',
            'is_active'        => true,
        ]);

        RotationGroupSubject::create([
            'rotation_group_id' => $rotGroup->id,
            'course_subject_id' => $csArt->id,
            'is_active'         => true,
        ]);

        $this->createAssignment($csArt, $rotGroup->id);

        $enr = $this->createStudentEnrollment('Estudiante Artes P2', 'DOC103');

        EnrollmentRotationGroup::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'rotation_group_id' => $rotGroup->id,
            'is_active'         => true,
        ]);

        // La rotación de Artes se aplica para el Período 2, NO para el Período 1
        app(RotationService::class)->applyRotation($rotGroup->id, $this->period2->id, $csArt->id);

        // Crear resultado en P1 solo para Matemáticas
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $csMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 4.2,
            'approval_status'   => 'APPROVED',
        ]);

        $builder = app(ReportDataBuilder::class);
        $dataP1 = $builder->buildReportData($enr, $this->period1, ReportType::PERIOD);

        $artRow = collect($dataP1->subjects)->firstWhere('subjectName', 'Artes');
        $this->assertNull($artRow, 'La rotación asignada para P2 no debe aparecer en el boletín de P1');
    }

    /**
     * TEST 4: Matrícula tardía:
     * No aparecen materias correspondientes a períodos que no aplicaban a la matrícula.
     */
    public function test_late_enrollment_does_not_synthesize_expected_subjects_for_unapplicable_periods(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csSpanish = $this->createCourseSubject('Español', 'ESP9');

        $this->createAssignment($csMath);
        $this->createAssignment($csSpanish);

        // Estudiante matriculado en P2 (10 de mayo de 2026, después de que P1 terminó el 30 de abril)
        $lateEnr = $this->createStudentEnrollment('Estudiante Tardío', 'DOC104', '2026-05-10');

        $this->assertFalse($lateEnr->wasEnrolledInPeriod($this->period1));
        $this->assertTrue($lateEnr->wasEnrolledInPeriod($this->period2));

        $builder = app(ReportDataBuilder::class);
        $dataP1 = $builder->buildReportData($lateEnr, $this->period1, ReportType::PERIOD);

        $this->assertEmpty($dataP1->subjects, 'Un período no aplicable a una matrícula tardía no debe mostrar materias esperadas');
    }

    /**
     * TEST 5: Materias evaluadas:
     * Las notas existentes permanecen intactas.
     */
    public function test_evaluated_subjects_preserve_their_exact_scores(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csSpanish = $this->createCourseSubject('Español', 'ESP9');

        $this->createAssignment($csMath);
        $this->createAssignment($csSpanish);

        $enr = $this->createStudentEnrollment('Estudiante Evaluado', 'DOC105');

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $csMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 4.8,
            'approval_status'   => 'APPROVED',
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $csSpanish->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 3.7,
            'approval_status'   => 'APPROVED',
        ]);

        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($enr, $this->period1, ReportType::PERIOD);

        $mathRow = collect($data->subjects)->firstWhere('subjectName', 'Matemáticas');
        $spanishRow = collect($data->subjects)->firstWhere('subjectName', 'Español');

        $this->assertEquals(4.8, $mathRow->scores[$this->period1->id]);
        $this->assertEquals(3.7, $spanishRow->scores[$this->period1->id]);
        $this->assertEquals('Básico', $mathRow->performanceLevel);
    }

    /**
     * TEST 6: Promedio:
     * Las materias sin nota no se interpretan como ceros ni alteran el promedio existente.
     */
    public function test_average_does_not_treat_missing_subjects_as_zeros(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csSpanish = $this->createCourseSubject('Español', 'ESP9');
        $csBio = $this->createCourseSubject('Biología', 'BIO9');

        $this->createAssignment($csMath);
        $this->createAssignment($csSpanish);
        $this->createAssignment($csBio);

        $enr = $this->createStudentEnrollment('Estudiante Promedio', 'DOC106');

        // Solo Matemáticas tiene nota = 4.0. Español y Biología están pendientes.
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $csMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($enr, $this->period1, ReportType::PERIOD);

        // El promedio debe ser 4.00, NO (4.0 + 0 + 0)/3 = 1.33
        $this->assertEquals(4.0, $data->summary->average);
    }

    /**
     * TEST 7: Conteo:
     * Refleja las materias esperadas conforme a las reglas académicas (incluidas las pendientes).
     */
    public function test_total_subjects_count_reflects_all_expected_subjects(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csSpanish = $this->createCourseSubject('Español', 'ESP9');
        $csBio = $this->createCourseSubject('Biología', 'BIO9');

        $this->createAssignment($csMath);
        $this->createAssignment($csSpanish);
        $this->createAssignment($csBio);

        $enr = $this->createStudentEnrollment('Estudiante Conteo', 'DOC107');

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $csMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($enr, $this->period1, ReportType::PERIOD);

        $this->assertCount(3, $data->subjects, 'Las filas deben contener las 3 materias esperadas');
        $this->assertEquals(3, $data->summary->total_subjects, 'El resumen debe reflejar 3 materias esperadas');
    }

    /**
     * TEST 8: Generación individual y masiva:
     * Ambas incluyen el mismo conjunto de materias esperadas para el mismo estudiante y período.
     */
    public function test_individual_and_bulk_generation_produce_same_expected_subjects(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csSpanish = $this->createCourseSubject('Español', 'ESP9');

        $this->createAssignment($csMath);
        $this->createAssignment($csSpanish);

        $enr = $this->createStudentEnrollment('Estudiante Paridad', 'DOC108');

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $csMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 4.5,
            'approval_status'   => 'APPROVED',
        ]);

        $service = app(ReportCardService::class);

        // 1. Generación individual (preview retorna binario PDF válido)
        $pdfIndividual = $service->generateForStudent($enr, $this->period1->id, ReportType::PERIOD, true, $this->adminUser);
        $this->assertStringStartsWith('%PDF-', $pdfIndividual);

        // 2. Generación masiva de la sección
        $bulkReports = $service->generateForSection($this->section->id, $this->period1->id, ReportType::PERIOD, $this->adminUser);
        $this->assertNotEmpty($bulkReports);

        // Validar directamente a través del dataBuilder individual vs precargado
        $builder = app(ReportDataBuilder::class);
        $dataIndividual = $builder->buildReportData($enr, $this->period1, ReportType::PERIOD);

        $htmlIndividual = view('reports.report-card', ['data' => $dataIndividual])->render();
        $this->assertStringContainsString('Matemáticas', $htmlIndividual);
        $this->assertStringContainsString('Español', $htmlIndividual);

        $sectionAssignments = AcademicAssignment::where('academic_year_id', $this->academicYear->id)
            ->where('section_id', $this->section->id)
            ->where('is_active', true)
            ->with(['teacher.user', 'courseSubject.subject'])
            ->get()
            ->groupBy('course_subject_id');

        $dataBulk = $builder->buildReportData($enr, $this->period1, ReportType::PERIOD, [
            'section_assignments' => $sectionAssignments,
        ]);

        $this->assertEquals(
            collect($dataIndividual->subjects)->pluck('subjectName')->sort()->values()->all(),
            collect($dataBulk->subjects)->pluck('subjectName')->sort()->values()->all()
        );
        $this->assertEquals($dataIndividual->summary->total_subjects, $dataBulk->summary->total_subjects);
    }

    /**
     * TEST 9: Sin duplicados:
     * Una materia no se repite por combinar fuentes de asignaciones y resultados existentes.
     */
    public function test_no_duplicate_rows_when_combining_assignments_and_results(): void
    {
        $csMath = $this->createCourseSubject('Matemáticas', 'MAT9');
        $csSpanish = $this->createCourseSubject('Español', 'ESP9');

        $this->createAssignment($csMath);
        $this->createAssignment($csSpanish);

        $enr = $this->createStudentEnrollment('Estudiante Sin Duplicados', 'DOC109');

        // Matemáticas tiene PeriodResult en P1
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $csMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($enr, $this->period1, ReportType::PERIOD);

        $subjectIds = collect($data->subjects)->pluck('subjectId');
        $this->assertEquals($subjectIds->unique()->count(), $subjectIds->count(), 'No deben existir materias duplicadas');
        $this->assertCount(2, $data->subjects);
    }

    /**
     * TEST 10: Aislamiento académico:
     * No se incorporan materias de otra sección, institución o año académico.
     */
    public function test_academic_isolation_prevents_leaking_subjects_from_other_sections_or_years(): void
    {
        // Materia de la sección actual
        $csMath = $this->createCourseSubject('Matemáticas 9A', 'MAT9A');
        $this->createAssignment($csMath);

        // Otra sección en otro curso
        $otherCourse = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Décimo',
            'level'          => 10,
            'academic_stage' => 'ACADEMIC',
            'is_active'      => true,
        ]);
        $otherSection = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $otherCourse->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '10B',
            'shift'            => 'MORNING',
            'is_active'        => true,
        ]);

        $subjectOther = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->area->id,
            'name'           => 'Física Décimo',
            'code'           => 'FIS10',
            'is_active'      => true,
        ]);
        $csOther = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $otherCourse->id,
            'subject_id'     => $subjectOther->id,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'academic_year_id'  => $this->academicYear->id,
            'course_subject_id' => $csOther->id,
            'section_id'        => $otherSection->id,
            'teacher_id'        => $this->teacher->id,
            'is_active'         => true,
        ]);

        $enr = $this->createStudentEnrollment('Estudiante Aislado', 'DOC110');

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enr->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $csMath->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        $builder = app(ReportDataBuilder::class);
        $data = $builder->buildReportData($enr, $this->period1, ReportType::PERIOD);

        $subjectNames = collect($data->subjects)->pluck('subjectName');
        $this->assertContains('Matemáticas 9A', $subjectNames);
        $this->assertNotContains('Física Décimo', $subjectNames, 'Materias de otra sección/curso no deben aparecer');
    }
}
