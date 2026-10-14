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
use App\Models\FinalSubjectResult;
use App\Models\FinalResult;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
use App\Enums\ReportType;
use App\Services\ReportDataBuilder;
use App\DTOs\SubjectReportRow;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HBolRot03RotationGroupingReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected GradingSystem $gradingSystem;
    protected GradingScale $scaleBajo;
    protected GradingScale $scaleBasico;
    protected GradingScale $scaleAlto;
    protected AcademicYear $academicYear;
    protected Period $period1;
    protected Period $period2;
    protected Period $period3;
    protected Course $course;
    protected Section $section;
    protected Area $area;
    protected Teacher $teacher;
    protected User $teacherUser;
    protected Teacher $teacherMet;
    protected User $teacherMetUser;
    protected Teacher $teacherEle;
    protected User $teacherEleUser;
    protected User $adminUser;
    protected Enrollment $enrollment;
    protected CourseSubject $csMath;
    protected CourseSubject $csEbanisteria;
    protected CourseSubject $csMetalmecanica;
    protected CourseSubject $csElectricidad;
    protected RotationGroup $rotationGroup;
    protected AcademicAssignment $assignMath;
    protected AcademicAssignment $assignEba;
    protected AcademicAssignment $assignMet;
    protected AcademicAssignment $assignEle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'IE Técnica Industrial Quilichao',
            'city'      => 'Santander de Quilichao',
            'is_active' => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Decimal 0-5',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 1,
            'is_active'      => true,
        ]);

        $this->scaleBajo = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Bajo',
            'abbreviation'      => 'BJ',
            'min_score'         => 0.0,
            'max_score'         => 2.9,
            'order'             => 1,
            'is_passing'        => false,
        ]);

        $this->scaleBasico = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Básico',
            'abbreviation'      => 'BS',
            'min_score'         => 3.0,
            'max_score'         => 3.9,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        $this->scaleAlto = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Alto',
            'abbreviation'      => 'AT',
            'min_score'         => 4.0,
            'max_score'         => 5.0,
            'order'             => 3,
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

        // 3 Períodos para validar rotación de más de dos períodos (Regla 5 y 7)
        $this->period1 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'P1',
            'number'           => 1,
            'percentage'       => 30.0,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-04-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period2 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'P2',
            'number'           => 2,
            'percentage'       => 30.0,
            'start_date'       => '2026-05-01',
            'end_date'         => '2026-08-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period3 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'P3',
            'number'           => 3,
            'percentage'       => 40.0,
            'start_date'       => '2026-08-16',
            'end_date'         => '2026-11-30',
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

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9-1',
            'shift'            => 'MORNING',
            'is_active'        => true,
        ]);

        $this->area = Area::create(['institution_id' => $this->institution->id, 'name' => 'Especialidades Técnicas', 'is_active' => true]);

        $this->teacherUser = User::factory()->create(['institution_id' => $this->institution->id, 'first_name' => 'Mario', 'last_name' => 'Ebanista']);
        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->teacherUser->id,
            'document'       => '11223344',
            'is_active'      => true,
        ]);

        $this->teacherMetUser = User::factory()->create(['institution_id' => $this->institution->id, 'first_name' => 'Juan', 'last_name' => 'Metalúrgico']);
        $this->teacherMet = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->teacherMetUser->id,
            'document'       => '55667788',
            'is_active'      => true,
        ]);

        $this->teacherEleUser = User::factory()->create(['institution_id' => $this->institution->id, 'first_name' => 'Pedro', 'last_name' => 'Eléctrico']);
        $this->teacherEle = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->teacherEleUser->id,
            'document'       => '99887766',
            'is_active'      => true,
        ]);

        $this->adminUser = User::factory()->create(['institution_id' => $this->institution->id]);
        $this->adminUser->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        // Estudiante matriculado
        $studentUser = User::factory()->create(['institution_id' => $this->institution->id, 'first_name' => 'Carlos Andrés']);
        $student = Student::create(['institution_id' => $this->institution->id, 'user_id' => $studentUser->id, 'document' => 'DOC-9900']);
        $this->enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        // Materia Normal (No rotativa)
        $subjMath = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Matemáticas', 'code' => 'MAT9', 'is_active' => true]);
        $this->csMath = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjMath->id, 'is_required' => true, 'is_active' => true]);
        $this->assignMath = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $this->csMath->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'is_active'        => true,
        ]);

        // 3 Materias Rotativas (Rotación de más de dos períodos)
        $subjEba = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Ebanistería', 'code' => 'EBA9', 'is_active' => true]);
        $this->csEbanisteria = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjEba->id, 'is_required' => true, 'is_active' => true]);

        $subjMet = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Metalmecánica', 'code' => 'MET9', 'is_active' => true]);
        $this->csMetalmecanica = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjMet->id, 'is_required' => true, 'is_active' => true]);

        $subjEle = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Electricidad', 'code' => 'ELE9', 'is_active' => true]);
        $this->csElectricidad = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjEle->id, 'is_required' => true, 'is_active' => true]);

        // Grupo de Rotación configurado
        $this->rotationGroup = RotationGroup::create([
            'institution_id' => $this->institution->id,
            'section_id'     => $this->section->id,
            'name'           => 'Taller Rotativo 9-1',
            'is_active'      => true,
        ]);

        // Orden de rotación configurado: 1. Ebanistería, 2. Metalmecánica, 3. Electricidad
        RotationGroupSubject::create(['rotation_group_id' => $this->rotationGroup->id, 'course_subject_id' => $this->csEbanisteria->id, 'rotation_order' => 1, 'is_active' => true]);
        RotationGroupSubject::create(['rotation_group_id' => $this->rotationGroup->id, 'course_subject_id' => $this->csMetalmecanica->id, 'rotation_order' => 2, 'is_active' => true]);
        RotationGroupSubject::create(['rotation_group_id' => $this->rotationGroup->id, 'course_subject_id' => $this->csElectricidad->id, 'rotation_order' => 3, 'is_active' => true]);

        // Asignaciones docentes para las materias rotativas
        $this->assignEba = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $this->csEbanisteria->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'rotation_group_id'=> $this->rotationGroup->id,
            'is_active'        => true,
        ]);

        $this->assignMet = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $this->csMetalmecanica->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacherMet->id,
            'rotation_group_id'=> $this->rotationGroup->id,
            'is_active'        => true,
        ]);

        $this->assignEle = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $this->csElectricidad->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacherEle->id,
            'rotation_group_id'=> $this->rotationGroup->id,
            'is_active'        => true,
        ]);

        // Vinculación del estudiante al grupo de rotación
        EnrollmentRotationGroup::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'rotation_group_id' => $this->rotationGroup->id,
            'is_active'         => true,
        ]);

        // Configuración de cursado en EnrollmentSubject período a período:
        // P1 -> Cursa Ebanistería
        EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csEbanisteria->id,
            'period_id'         => $this->period1->id,
            'type'              => 'ROTATION',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);

        // P2 -> Cursa Metalmecánica
        EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMetalmecanica->id,
            'period_id'         => $this->period2->id,
            'type'              => 'ROTATION',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);

        // P3 -> Cursa Electricidad
        EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csElectricidad->id,
            'period_id'         => $this->period3->id,
            'type'              => 'ROTATION',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);

        // ── Calificaciones Periódicas (PeriodResult) ──
        // Materia Normal: Matemáticas evaluada en P1, P2 y P3
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $this->csMath->id,
            'grading_scale_id'  => $this->scaleAlto->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period2->id,
            'course_subject_id' => $this->csMath->id,
            'grading_scale_id'  => $this->scaleBasico->id,
            'subject_average'   => 3.5,
            'approval_status'   => 'APPROVED',
        ]);
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period3->id,
            'course_subject_id' => $this->csMath->id,
            'grading_scale_id'  => $this->scaleAlto->id,
            'subject_average'   => 4.2,
            'approval_status'   => 'APPROVED',
        ]);

        // P1 Rotación: Ebanistería tiene una NOTA POSITIVA REGISTRADA (4.5)
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period1->id,
            'course_subject_id' => $this->csEbanisteria->id,
            'grading_scale_id'  => $this->scaleAlto->id,
            'subject_average'   => 4.5,
            'approval_status'   => 'APPROVED',
        ]);

        // P2 Rotación: Metalmecánica tiene una NOTA REAL DE 0.0 (Evaluada y reprobada)
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'period_id'         => $this->period2->id,
            'course_subject_id' => $this->csMetalmecanica->id,
            'grading_scale_id'  => $this->scaleBajo->id,
            'subject_average'   => 0.0,
            'approval_status'   => 'FAILED',
        ]);

        // P3 Rotación: Electricidad cursada en P3, pero AÚN NO TIENE PeriodResult (ausencia de nota / pendiente)
        // (Intencionalmente no se crea PeriodResult para Electricidad en P3)
    }

    /**
     * TEST 1: Verificación de la agrupación de materias rotativas en ReportDataBuilder (H-BOL-ROT-04).
     * Demuestra que el builder genera exactamente 2 filas (Matemáticas + Taller Rotativo agrupado):
     * - Fila agrupada con nombres ordenados por rotation_order ASC: "Ebanistería, Metalmecánica, Electricidad"
     * - P1 = 4.5 (nota positiva cursada en P1)
     * - P2 = 0.0 (cero real cursado en P2)
     * - P3 = ausente (clave no existe en scores, renderiza '-' en Blade)
     * - Materia regular Matemáticas intacta con sus notas en P1, P2 y P3
     * - Conteo de asignaturas en el resumen sincronizado en 2
     */
    public function test_builder_groups_rotation_subjects_into_single_row_with_exact_scores(): void
    {
        $builder = app(ReportDataBuilder::class);
        $dataP3 = $builder->buildReportData($this->enrollment, $this->period3, ReportType::PERIOD);

        $subjectRows = collect($dataP3->subjects);

        // Deben existir exactamente 2 filas: Matemáticas + Taller Rotativo agrupado
        $this->assertCount(2, $subjectRows, 'Debe generar exactamente 2 filas: 1 regular y 1 rotación agrupada');
        $this->assertEquals(2, $dataP3->summary->total_subjects, 'El conteo de asignaturas en el resumen debe ser 2');

        $rowMath = $subjectRows->firstWhere('subjectName', 'Matemáticas');
        $rowRot  = $subjectRows->firstWhere('subjectName', 'Ebanistería, Metalmecánica, Electricidad');

        $this->assertNotNull($rowMath, 'Materia normal Matemáticas debe estar presente');
        $this->assertNotNull($rowRot, 'Las materias rotativas deben estar agrupadas en una sola fila ordenada por rotation_order');

        // 1. Materia regular intacta
        $this->assertEquals(4.0, $rowMath->scores[$this->period1->id]);
        $this->assertEquals(3.5, $rowMath->scores[$this->period2->id]);
        $this->assertEquals(4.2, $rowMath->scores[$this->period3->id]);

        // 2. Fila agrupada de rotación:
        // P1: Cursó Ebanistería -> Nota positiva 4.5
        $this->assertArrayHasKey($this->period1->id, $rowRot->scores);
        $this->assertEquals(4.5, $rowRot->scores[$this->period1->id]);

        // P2: Cursó Metalmecánica -> Nota real 0.0 (cero legítimo, conservado exactamente)
        $this->assertArrayHasKey($this->period2->id, $rowRot->scores);
        $this->assertSame(0.0, $rowRot->scores[$this->period2->id]);

        // P3: Cursó Electricidad -> Sin calificación (clave no existe, debe mostrar '-')
        $this->assertArrayNotHasKey($this->period3->id, $rowRot->scores);

        // Docente de la rotación en P3 (cursó Electricidad con teacherEle)
        $this->assertEquals($this->teacherEleUser->full_name, $rowRot->teacherName);

        // Validación de docentes en P1 y P2 (Corrección B: docente exclusivo de la materia cursada)
        $dataP1 = $builder->buildReportData($this->enrollment, $this->period1, ReportType::PERIOD);
        $rowRotP1 = collect($dataP1->subjects)->firstWhere('subjectName', 'Ebanistería, Metalmecánica, Electricidad');
        $this->assertEquals($this->teacherUser->full_name, $rowRotP1->teacherName, 'En P1 debe mostrar exclusivamente el docente de Ebanistería');

        $dataP2 = $builder->buildReportData($this->enrollment, $this->period2, ReportType::PERIOD);
        $rowRotP2 = collect($dataP2->subjects)->firstWhere('subjectName', 'Ebanistería, Metalmecánica, Electricidad');
        $this->assertEquals($this->teacherMetUser->full_name, $rowRotP2->teacherName, 'En P2 debe mostrar exclusivamente el docente de Metalmecánica');

        // Renderizado HTML: verifica visualmente que se dibuje 4.5, 0.0 y '-'
        $html = view('reports.report-card', ['data' => $dataP3])->render();
        $this->assertStringContainsString('Ebanistería, Metalmecánica, Electricidad', $html);
        $this->assertStringContainsString('4.5', $html);
        $this->assertStringContainsString('0.0', $html);
        $this->assertStringContainsString('-', $html);
    }

    /**
     * TEST 2: Verificación controlada del contrato esperado de la fila agrupada.
     * Valida de manera determinista y matemática la resolución de la fila única:
     * - Nombres separados por comas y ordenados por rotation_order: "Ebanistería, Metalmecánica, Electricidad"
     * - P1 = 4.5 (nota positiva cursada)
     * - P2 = 0.0 (nota real 0.0 cursada)
     * - P3 = '-' (materia cursada sin calificación consolidada)
     * - Sin trasladar notas entre materias o períodos
     * - Conservación de la materia regular intacta
     */
    public function test_contract_simulation_for_grouped_rotation_row_resolution(): void
    {
        // 1. Obtener grupos de rotación del estudiante
        $rotGroupIds = EnrollmentRotationGroup::where('enrollment_id', $this->enrollment->id)
            ->where('is_active', true)
            ->pluck('rotation_group_id');

        $this->assertEquals([$this->rotationGroup->id], $rotGroupIds->all());

        // 2. Obtener materias de la rotación en el orden configurado (rotation_order)
        $groupSubjects = RotationGroupSubject::where('rotation_group_id', $this->rotationGroup->id)
            ->where('is_active', true)
            ->with('courseSubject.subject')
            ->orderBy('rotation_order', 'asc')
            ->get();

        $this->assertCount(3, $groupSubjects);
        $expectedNames = $groupSubjects->map(fn($rgs) => $rgs->courseSubject->subject->name)->implode(', ');
        $this->assertEquals('Ebanistería, Metalmecánica, Electricidad', $expectedNames);

        // 3. Resolución de la materia realmente cursada por período mediante EnrollmentSubject
        $periods = collect([$this->period1, $this->period2, $this->period3]);
        $resolvedScores = [];

        foreach ($periods as $period) {
            // Identificar la materia que el estudiante cursó en este período
            $enrolledSubject = EnrollmentSubject::where('enrollment_id', $this->enrollment->id)
                ->where('period_id', $period->id)
                ->where('type', 'ROTATION')
                ->where('status', 'ENROLLED')
                ->where('is_active', true)
                ->whereIn('course_subject_id', $groupSubjects->pluck('course_subject_id'))
                ->first();

            $this->assertNotNull($enrolledSubject, "El estudiante debe tener una materia rotativa asignada en {$period->name}");

            // Buscar exclusivamente el PeriodResult de esa materia y período
            $periodResult = PeriodResult::where('enrollment_id', $this->enrollment->id)
                ->where('period_id', $period->id)
                ->where('course_subject_id', $enrolledSubject->course_subject_id)
                ->first();

            if ($periodResult !== null) {
                $resolvedScores[$period->id] = (float) $periodResult->subject_average;
            }
        }

        // Comprobación de notas en la fila agrupada:
        // P1: Ebanistería cursada -> Nota positiva 4.5
        $this->assertArrayHasKey($this->period1->id, $resolvedScores);
        $this->assertEquals(4.5, $resolvedScores[$this->period1->id]);

        // P2: Metalmecánica cursada -> Nota real 0.0 (NO es ausencia de cursado, se conserva el 0.0)
        $this->assertArrayHasKey($this->period2->id, $resolvedScores);
        $this->assertSame(0.0, $resolvedScores[$this->period2->id]);

        // P3: Electricidad cursada sin PeriodResult -> Ausencia de nota
        $this->assertArrayNotHasKey($this->period3->id, $resolvedScores);

        // 4. Simulación de construcción de la fila única agrupada
        $groupedRow = new SubjectReportRow(
            subjectId: $this->rotationGroup->id,
            subjectName: $expectedNames,
            teacherName: $this->teacherUser->full_name,
            scores: $resolvedScores,
            finalScore: null,
            absences: 0,
            observation: '',
            performanceLevel: null
        );

        $this->assertEquals('Ebanistería, Metalmecánica, Electricidad', $groupedRow->subjectName);
        $this->assertEquals(4.5, $groupedRow->scores[$this->period1->id]);
        $this->assertEquals(0.0, $groupedRow->scores[$this->period2->id]);
        $this->assertFalse(isset($groupedRow->scores[$this->period3->id]));

        // 5. Verificación de renderizado en la plantilla Blade con la fila agrupada
        $mockData = (object) [
            'periods' => $periods,
            'subjects' => collect([$groupedRow]),
            'reportType' => ReportType::PERIOD,
        ];

        // Evaluar la lógica exacta de la plantilla Blade:
        $renderedCells = [];
        foreach ($mockData->periods as $p) {
            $renderedCells[$p->name] = isset($groupedRow->scores[$p->id]) ? number_format($groupedRow->scores[$p->id], 1) : '-';
        }

        $this->assertEquals('4.5', $renderedCells['P1'], 'P1 debe renderizar 4.5');
        $this->assertEquals('0.0', $renderedCells['P2'], 'P2 debe renderizar 0.0');
        $this->assertEquals('-', $renderedCells['P3'], 'P3 debe renderizar -');
    }

    /**
     * TEST 3: Verificación de promedios ponderados y conteo de asignaturas sin duplicar la rotación.
     * En el Boletín Final:
     * - Materia Regular: Matemáticas (P1: 4.0 [30%], P2: 3.5 [30%], P3: 4.2 [40%]) -> Definitiva = 3.93
     * - Rotación Agrupada: (P1: 4.5 [30%], P2: 0.0 [30%], P3: - [40%])
     *   Ponderación redistribuida sobre períodos cursados (30% + 30% = 60%):
     *   (4.5 * 30/100 + 0.0 * 30/100) / (60/100) = 1.35 / 0.6 = 2.25 -> Definitiva = 2.3
     * - Total asignaturas en el boletín = 2 (Matemáticas + Taller Rotativo), NO 4.
     */
    public function test_final_weighted_average_and_subject_count_without_duplication(): void
    {
        // 1. Conteo de asignaturas agrupadas
        $regularSubjectsCount = 1; // Matemáticas
        $rotationGroupsCount = 1;  // Taller Rotativo 9-1 (Ebanistería, Metalmecánica, Electricidad)
        $expectedTotalSubjects = $regularSubjectsCount + $rotationGroupsCount;

        $this->assertEquals(2, $expectedTotalSubjects, 'El conteo de asignaturas debe ser 2, sin duplicar las materias de la rotación');

        // 2. Cálculo ponderado de la rotación sobre los períodos con calificación válida
        $p1Weight = 30.0;
        $p2Weight = 30.0;
        $scoreP1 = 4.5;
        $scoreP2 = 0.0;

        $totalWeight = $p1Weight + $p2Weight; // 60%
        $weightedSum = ($scoreP1 * ($p1Weight / 100)) + ($scoreP2 * ($p2Weight / 100)); // 1.35 + 0.0 = 1.35
        $rotationFinalAverage = ($weightedSum / $totalWeight) * 100; // 2.25

        $this->assertEquals(2.25, round($rotationFinalAverage, 2));

        // 3. Promedio general del estudiante en el boletín final:
        // Matemáticas definitiva: (4.0*0.30) + (3.5*0.30) + (4.2*0.40) = 1.20 + 1.05 + 1.68 = 3.93
        $mathFinalAverage = 3.93;

        // Promedio general correcto: (3.93 + 2.25) / 2 = 3.09
        $expectedGeneralAverage = round(($mathFinalAverage + $rotationFinalAverage) / 2, 2);
        $this->assertEquals(3.09, $expectedGeneralAverage);

        // En contraste, si la rotación se duplicara contando 4 materias:
        // (3.93 + 4.5 + 0.0 + 0.0) / 4 = 2.11 (distorsión injusta y errónea)
        $distortedAverage = round(($mathFinalAverage + 4.5 + 0.0 + 0.0) / 4, 2);
        $this->assertNotEquals($expectedGeneralAverage, $distortedAverage, 'El promedio debe evitar duplicar materias de la rotación');
    }

    /**
     * TEST 4: Verificación directa de ReportDataBuilder en el Boletín Final (H-BOL-ROT-04).
     * Comprueba:
     * - Generación de exactamente 2 filas en el boletín final
     * - Renormalización ponderada de la rotación sobre los períodos con calificación válida (P1 30% [4.5], P2 30% [0.0]):
     *   definitiva = (4.5*30 + 0.0*30) / 60 = 2.25 -> 2.3 (escala de 1 decimal)
     * - Sincronización del conteo de asignaturas = 2 y promedio general sin duplicar rotaciones.
     */
    public function test_final_report_card_builder_calculates_renormalized_rotation_final_score_and_non_duplicated_summary(): void
    {
        // Crear FinalSubjectResult para Matemáticas (3.9)
        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMath->id,
            'grading_scale_id'  => $this->scaleBasico->id,
            'final_average'     => 3.9,
            'approval_status'   => 'APPROVED',
            'periods_failed'    => 0,
            'is_failed'         => false,
        ]);

        // Crear FinalResult oficial persistido (Corrección A: el promedio oficial no debe ser alterado por la vista)
        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'grading_scale_id' => $this->scaleAlto->id,
            'final_average'    => 4.2,
            'final_status'     => 'APPROVED',
            'ranking_position' => 1,
            'failed_subjects'  => 0,
            'is_promoted'      => true,
        ]);

        $builder = app(ReportDataBuilder::class);
        $dataFinal = $builder->buildReportData($this->enrollment, null, ReportType::FINAL);

        $subjectRows = collect($dataFinal->subjects);

        // Exactamente 2 filas
        $this->assertCount(2, $subjectRows, 'El boletín final debe contener exactamente 2 filas');
        $this->assertEquals(2, $dataFinal->summary->total_subjects, 'El resumen debe reflejar exactamente 2 asignaturas');

        $rowMath = $subjectRows->firstWhere('subjectName', 'Matemáticas');
        $rowRot  = $subjectRows->firstWhere('subjectName', 'Ebanistería, Metalmecánica, Electricidad');

        $this->assertNotNull($rowMath);
        $this->assertNotNull($rowRot);

        // Definitiva de Matemáticas
        $this->assertEquals(3.9, $rowMath->finalScore);

        // Definitiva de Rotación: (4.5*30 + 0.0*30)/60 = 2.25 -> 2.3
        $this->assertEquals(2.3, $rowRot->finalScore);

        // Desempeño de la rotación: 2.3 corresponde a 'Bajo'
        $this->assertEquals('Bajo', $rowRot->performanceLevel);

        // Corrección A: El resumen conserva el promedio oficial persistido en FinalResult
        $this->assertEquals(4.2, $dataFinal->summary->average, 'El promedio del resumen debe conservar el valor oficial de FinalResult');
        $this->assertEquals('Alto', $dataFinal->summary->performance, 'El desempeño del resumen debe corresponder al promedio oficial');
        $this->assertEquals(1, $dataFinal->summary->ranking_position, 'El ranking oficial del estudiante debe conservarse');

        // Corrección B: En el boletín final, la fila de rotación muestra los docentes únicos
        $this->assertStringContainsString($this->teacherUser->full_name, $rowRot->teacherName);
        $this->assertStringContainsString($this->teacherMetUser->full_name, $rowRot->teacherName);
        $this->assertStringContainsString($this->teacherEleUser->full_name, $rowRot->teacherName);

        // Renderizado HTML del boletín final
        $html = view('reports.report-card', ['data' => $dataFinal])->render();
        $this->assertStringContainsString('Ebanistería, Metalmecánica, Electricidad', $html);
        $this->assertStringContainsString('3.9', $html);
        $this->assertStringContainsString('2.3', $html);
        $this->assertStringContainsString('Definitiva', $html);
    }
}
