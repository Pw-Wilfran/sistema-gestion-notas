<?php

namespace Tests\Feature\Api;

use App\Enums\ReportType;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\PeriodResult;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ActivityGradebookService;
use App\Services\EnrollmentService;
use App\Services\FinalResultService;
use App\Services\FinalSubjectResultService;
use App\Services\GradeCalculationService;
use App\Services\GradeService;
use App\Services\PeriodClosingService;
use App\Services\PeriodResultService;
use App\Services\ReportCardService;
use App\Services\ReportDataBuilder;
use App\Services\StudentSummaryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Suite de pruebas y protección para el ciclo de vida de matrículas tardías
 * a mitad del año académico (Fase 1: Exclusivamente Pruebas y Reproducción).
 *
 * Ninguna lógica productiva ha sido alterada.
 */
class LateEnrollmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected GradingSystem $gradingSystem;
    protected AcademicYear $academicYear;
    protected Course $course;
    protected Section $section;
    protected Area $area;
    protected Subject $subject;
    protected CourseSubject $courseSubject;
    protected Teacher $teacher;
    protected User $teacherUser;
    protected User $adminUser;
    protected AcademicAssignment $assignment;

    protected Period $p1;
    protected Period $p2;
    protected Period $p3;
    protected Period $p4;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        $this->institution = Institution::create([
            'name'      => 'Colegio Test Matrícula Tardía',
            'is_active' => true,
        ]);

        $adminRole = Role::where('name', 'ADMINISTRADOR')->firstOrFail();
        $teacherRole = Role::where('name', 'DOCENTE')->firstOrFail();

        $this->adminUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'is_active'      => true,
        ]);
        $this->adminUser->roles()->attach($adminRole->id);
        Auth::login($this->adminUser);

        $this->teacherUser = User::factory()->create([
            'institution_id' => $this->institution->id,
            'is_active'      => true,
        ]);
        $this->teacherUser->roles()->attach($teacherRole->id);

        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->teacherUser->id,
            'document'       => 'DOC-TEACHER-01',
            'is_active'      => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Escala Cuantitativa 0-5',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 2,
            'is_active'      => true,
        ]);

        GradingScale::create(['institution_id' => $this->institution->id, 'grading_system_id' => $this->gradingSystem->id, 'name' => 'Bajo', 'min_score' => 0.0, 'max_score' => 2.99, 'is_passing' => false]);
        GradingScale::create(['institution_id' => $this->institution->id, 'grading_system_id' => $this->gradingSystem->id, 'name' => 'Básico', 'min_score' => 3.0, 'max_score' => 3.99, 'is_passing' => true]);
        GradingScale::create(['institution_id' => $this->institution->id, 'grading_system_id' => $this->gradingSystem->id, 'name' => 'Alto', 'min_score' => 4.0, 'max_score' => 4.59, 'is_passing' => true]);
        GradingScale::create(['institution_id' => $this->institution->id, 'grading_system_id' => $this->gradingSystem->id, 'name' => 'Superior', 'min_score' => 4.6, 'max_score' => 5.0, 'is_passing' => true]);

        // Año académico con las 4 fechas base solicitadas
        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => '2026',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        // Períodos exactos según especificación
        $this->p1 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Periodo 1',
            'number'           => 1,
            'percentage'       => 25.0,
            'start_date'       => '2026-01-15',
            'end_date'         => '2026-03-31',
            'status'           => 'CLOSED',
            'is_active'        => true,
        ]);

        $this->p2 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Periodo 2',
            'number'           => 2,
            'percentage'       => 25.0,
            'start_date'       => '2026-04-01',
            'end_date'         => '2026-06-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->p3 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Periodo 3',
            'number'           => 3,
            'percentage'       => 25.0,
            'start_date'       => '2026-06-16',
            'end_date'         => '2026-08-31',
            'status'           => 'INACTIVE',
            'is_active'        => false,
        ]);

        $this->p4 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Periodo 4',
            'number'           => 4,
            'percentage'       => 25.0,
            'start_date'       => '2026-09-01',
            'end_date'         => '2026-11-30',
            'status'           => 'INACTIVE',
            'is_active'        => false,
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Séptimo A',
            'level'          => '1',
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '7A-01',
            'is_active'        => true,
        ]);

        $this->area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Ciencias Básicas',
            'is_active'      => true,
        ]);

        $this->subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->area->id,
            'name'           => 'Matemáticas',
            'code'           => 'MAT-701',
            'is_active'      => true,
        ]);

        $this->courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subject->id,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $this->assignment = AcademicAssignment::create([
            'institution_id'    => $this->institution->id,
            'teacher_id'        => $this->teacher->id,
            'course_subject_id' => $this->courseSubject->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'is_active'         => true,
        ]);
    }

    /**
     * Helper para crear un estudiante con matrícula activa.
     */
    protected function createStudentWithEnrollment(string $doc, string $firstName, string $lastName, string $enrollmentDate): Enrollment
    {
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'first_name'     => $firstName,
            'last_name'      => $lastName,
            'is_active'      => true,
        ]);

        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $user->id,
            'document'       => $doc,
            'is_active'      => true,
        ]);

        $enrollmentService = app(EnrollmentService::class);
        return $enrollmentService->create([
            'student_id'      => $student->id,
            'section_id'      => $this->section->id,
            'enrollment_date' => $enrollmentDate,
        ], $this->academicYear);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CASO 1 — ESTUDIANTE REGULAR (Protección de comportamiento estándar)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_case_1_regular_student_requires_and_calculates_all_periods_successfully(): void
    {
        // Estudiante matriculado antes de finalizar P1 (16 de enero)
        $enrollment = $this->createStudentWithEnrollment('REG-1001', 'Juan', 'Perez', '2026-01-16');

        // Para este estudiante regular, P1, P2, P3 y P4 aplican obligatoriamente
        $this->assertTrue($enrollment->is_active);
        $this->assertEquals('ACTIVE', $enrollment->status);

        // Crear actividades y notas en los 4 períodos
        $gradeService = app(GradeService::class);
        $closingService = app(PeriodClosingService::class);

        // P1 (ya estaba cerrado en el setup, registramos su nota y PeriodResult histórico)
        $actP1 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p1->id,
            'name'             => 'Examen P1',
            'type'             => 'EXAM',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $enrollment->id,
            'activity_id'    => $actP1->id,
            'graded_by'      => $this->teacherUser->id,
            'value'          => 4.0,
        ]);
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $enrollment->id,
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->courseSubject->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);
        PeriodClosing::create([
            'institution_id'          => $this->institution->id,
            'period_id'               => $this->p1->id,
            'closed_by'               => $this->adminUser->id,
            'closed_at'               => '2026-03-31 18:00:00',
            'total_students'          => 1,
            'total_results_generated' => 1,
            'grades_closed'           => true,
            'recoveries_enabled'      => true,
        ]);

        // P2 (Activo -> Calificar -> Cerrar)
        $actP2 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'Taller P2',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP2, [['enrollment_id' => $enrollment->id, 'value' => 4.4]], $this->teacherUser->id, $this->institution->id);
        $closingService->close($this->p2->id, $this->adminUser->id);

        // P3 (Activar -> Calificar -> Cerrar)
        $this->p3->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP3 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p3->id,
            'name'             => 'Taller P3',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP3, [['enrollment_id' => $enrollment->id, 'value' => 4.2]], $this->teacherUser->id, $this->institution->id);
        $closingService->close($this->p3->id, $this->adminUser->id);

        // P4 (Activar -> Calificar -> Cerrar)
        $this->p4->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP4 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p4->id,
            'name'             => 'Taller P4',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP4, [['enrollment_id' => $enrollment->id, 'value' => 4.6]], $this->teacherUser->id, $this->institution->id);
        $closingService->close($this->p4->id, $this->adminUser->id);

        // Consolidación final de la asignatura y anual global
        $finalSubjectService = app(FinalSubjectResultService::class);
        $fsr = $finalSubjectService->calculateForStudentAndSubject($enrollment->id, $this->courseSubject->id);

        $this->assertNotNull($fsr);
        $this->assertEquals('APPROVED', $fsr->approval_status);
        // Promedio esperado: (4.0*0.25) + (4.4*0.25) + (4.2*0.25) + (4.6*0.25) = 1.0 + 1.1 + 1.05 + 1.15 = 4.30
        $this->assertEquals(4.30, (float) $fsr->final_average);

        $finalResultService = app(FinalResultService::class);
        $fr = $finalResultService->calculateForStudent($enrollment->id);

        $this->assertNotNull($fr);
        $this->assertTrue($fr->is_promoted);
        $this->assertEquals('APPROVED', $fr->final_status);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CASO 2 — ESTUDIANTE MATRICULADO DESPUÉS DE P1 (Fase 3: Consolidación exitosa sin P1)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_case_2_late_enrolled_student_after_p1_successfully_calculates_final_subject_result(): void
    {
        // Estudiante matriculado el 10 de mayo de 2026 (P1 terminó el 31 de marzo)
        $lateEnrollment = $this->createStudentWithEnrollment('TAR-2002', 'Camila', 'Suarez', '2026-05-10');

        // Cerrar P1 administrativamente
        PeriodClosing::create([
            'institution_id'          => $this->institution->id,
            'period_id'               => $this->p1->id,
            'closed_by'               => $this->adminUser->id,
            'closed_at'               => '2026-03-31 18:00:00',
            'total_students'          => 0,
            'total_results_generated' => 0,
            'grades_closed'           => true,
            'recoveries_enabled'      => true,
        ]);

        // Simular que el estudiante cursa normalmente P2, P3 y P4
        $gradeService = app(GradeService::class);
        $closingService = app(PeriodClosingService::class);

        // P2
        $actP2 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'Taller P2',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP2, [['enrollment_id' => $lateEnrollment->id, 'value' => 4.5]], $this->teacherUser->id, $this->institution->id);
        $closingService->close($this->p2->id, $this->adminUser->id);

        // P3
        $this->p3->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP3 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p3->id,
            'name'             => 'Taller P3',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP3, [['enrollment_id' => $lateEnrollment->id, 'value' => 4.0]], $this->teacherUser->id, $this->institution->id);
        $closingService->close($this->p3->id, $this->adminUser->id);

        // P4
        $this->p4->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP4 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p4->id,
            'name'             => 'Taller P4',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP4, [['enrollment_id' => $lateEnrollment->id, 'value' => 4.4]], $this->teacherUser->id, $this->institution->id);
        $closingService->close($this->p4->id, $this->adminUser->id);

        // Demostrar el nuevo comportamiento (Fase 3):
        // FinalSubjectResultService calcula exitosamente sin exigir P1 (porque P1 no le aplicaba)
        // y redistribuye proporcionalmente los pesos de P2, P3 y P4 (75%)
        $finalSubjectService = app(FinalSubjectResultService::class);
        $fsr = $finalSubjectService->calculateForStudentAndSubject($lateEnrollment->id, $this->courseSubject->id);

        $this->assertNotNull($fsr, 'FinalSubjectResult debe generarse exitosamente para estudiante tardío sin P1');
        $this->assertEquals('APPROVED', $fsr->approval_status);
        // Cálculo proporcional redistribuido:
        // P2=4.5 (25%), P3=4.0 (25%), P4=4.4 (25%) -> (1.125 + 1.0 + 1.1) = 3.225 / 75 * 100 = 4.30
        $this->assertEquals(4.30, (float) $fsr->final_average, 'Promedio final debe redistribuir el peso proporcionalmente al 75% evaluado');
        $this->assertEquals(0, $fsr->periods_failed);
        $this->assertFalse($fsr->is_failed);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CASO 3 — ESTUDIANTE QUE INGRESA DURANTE P2 (Elegibilidad en P2 intacta)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_case_3_student_enrolled_during_active_p2_can_receive_grades_and_generate_p2_report_card(): void
    {
        // P2 es 2026-04-01 -> 2026-06-15. Estudiante ingresa el 2026-05-10
        $enrollment = $this->createStudentWithEnrollment('DUR-3003', 'Sofia', 'Rodriguez', '2026-05-10');

        // 1. Verificar que el estudiante aparece en el universo elegible de la asignación para P2
        $eligibleEnrollments = $this->assignment->getEnrollments($this->p2->id);
        $this->assertTrue($eligibleEnrollments->pluck('id')->contains($enrollment->id));

        // 2. Docente califica en P2
        $actP2 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'Evaluación P2',
            'type'             => 'EXAM',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $gradeService = app(GradeService::class);
        $stored = $gradeService->bulkStore($actP2, [
            ['enrollment_id' => $enrollment->id, 'value' => 4.8],
        ], $this->teacherUser->id, $this->institution->id);

        $this->assertEquals(1, $stored);

        // 3. Consolidar PeriodResult en P2
        $periodResultService = app(PeriodResultService::class);
        $periodResultService->calculateForAssignment($this->assignment->id, $this->p2->id);

        $pr = PeriodResult::where('enrollment_id', $enrollment->id)
            ->where('period_id', $this->p2->id)
            ->first();

        $this->assertNotNull($pr);
        $this->assertEquals(4.8, (float) $pr->subject_average);
        $this->assertEquals('APPROVED', $pr->approval_status);

        // 4. Generar boletín del período 2
        $reportCardService = app(ReportCardService::class);
        $reportCard = $reportCardService->generateForStudent($enrollment, $this->p2->id, ReportType::PERIOD, false, $this->adminUser);

        $this->assertNotNull($reportCard);
        $this->assertEquals('GENERATED', $reportCard->status);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CASO 4 — RANGO DE FECHAS Y LÍMITES TEMPORALES (Documentación de límites)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_case_4_date_boundary_rules_conceptual_verification(): void
    {
        // Período 1: 2026-01-15 -> 2026-03-31
        $p1End = Carbon::parse($this->p1->end_date);

        // Límite 1: Matrícula antes de terminar el período
        $dateBeforeEnd = Carbon::parse('2026-03-15');
        $this->assertTrue($dateBeforeEnd->lt($p1End));
        // Concepto: P1 APLICA

        // Límite 2: Matrícula exactamente el día que termina el período
        $dateExactEnd = Carbon::parse('2026-03-31');
        $this->assertTrue($dateExactEnd->equalTo($p1End));
        $this->assertTrue($dateExactEnd->lte($p1End));
        // Concepto: Regla inclusiva estándar en el sistema escolar (lte): P1 APLICA

        // Límite 3: Matrícula después de terminar el período
        $dateAfterEnd = Carbon::parse('2026-04-01');
        $this->assertTrue($dateAfterEnd->gt($p1End));
        // Concepto: P1 NO APLICA

        // Límite 4: Matrícula a mitad de P2 (P2: 2026-04-01 -> 2026-06-15)
        $p2End = Carbon::parse($this->p2->end_date);
        $dateDuringP2 = Carbon::parse('2026-05-10');
        $this->assertTrue($dateDuringP2->gt($p1End), 'Es posterior al fin de P1 (P1 No Aplica)');
        $this->assertTrue($dateDuringP2->lte($p2End), 'Es anterior o igual al fin de P2 (P2 Aplica)');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CASO 5 — PROTEGER ESTUDIANTES REGULARES CON PERIODOS FALTANTES
    // ─────────────────────────────────────────────────────────────────────────

    public function test_case_5_regular_student_missing_p1_remains_blocked(): void
    {
        // Estudiante regular matriculado en enero (2026-01-16)
        $regularStudent = $this->createStudentWithEnrollment('REG-FAILS', 'Andres', 'Molina', '2026-01-16');

        // Cierre de P1 sin que este estudiante haya tenido nota
        PeriodClosing::create([
            'institution_id'          => $this->institution->id,
            'period_id'               => $this->p1->id,
            'closed_by'               => $this->adminUser->id,
            'closed_at'               => '2026-03-31 18:00:00',
            'total_students'          => 1,
            'total_results_generated' => 0,
            'grades_closed'           => true,
            'recoveries_enabled'      => true,
        ]);

        // Cursó P2, P3 y P4
        $gradeService = app(GradeService::class);
        $closingService = app(PeriodClosingService::class);

        $actP2 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'P2 Act',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP2, [['enrollment_id' => $regularStudent->id, 'value' => 5.0]], $this->teacherUser->id, $this->institution->id);
        $closingService->close($this->p2->id, $this->adminUser->id);

        $this->p3->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP3 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p3->id,
            'name'             => 'P3 Act',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP3, [['enrollment_id' => $regularStudent->id, 'value' => 5.0]], $this->teacherUser->id, $this->institution->id);
        $closingService->close($this->p3->id, $this->adminUser->id);

        $this->p4->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP4 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p4->id,
            'name'             => 'P4 Act',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP4, [['enrollment_id' => $regularStudent->id, 'value' => 5.0]], $this->teacherUser->id, $this->institution->id);
        $closingService->close($this->p4->id, $this->adminUser->id);

        // Para este estudiante regular que faltó a P1, el sistema DEBE seguir exigiendo P1 y fallar.
        // La futura implementación NO debe perdonarle P1 a estudiantes matriculados desde enero.
        $finalSubjectService = app(FinalSubjectResultService::class);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('No existe resultado de periodo para el periodo Periodo 1.');

        $finalSubjectService->calculateForStudentAndSubject($regularStudent->id, $this->courseSubject->id);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CASO 6 — NO TOCAR BOLETINES TODAVÍA (Documentar representación actual)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_case_6_report_card_data_builder_shows_dash_for_missing_p1_and_grade_for_p2(): void
    {
        $lateEnrollment = $this->createStudentWithEnrollment('BOL-6006', 'Lucas', 'Diaz', '2026-05-10');

        // Nota en P2
        $actP2 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'P2 Actividad',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $gradeService = app(GradeService::class);
        $gradeService->bulkStore($actP2, [['enrollment_id' => $lateEnrollment->id, 'value' => 4.5]], $this->teacherUser->id, $this->institution->id);

        $periodResultService = app(PeriodResultService::class);
        $periodResultService->calculateForAssignment($this->assignment->id, $this->p2->id);

        // Construir datos del boletín
        $dataBuilder = app(ReportDataBuilder::class);
        $reportData = $dataBuilder->buildReportData($lateEnrollment, $this->p2, ReportType::PERIOD);

        $subjectRow = $reportData->subjects->first();
        $this->assertNotNull($subjectRow);

        // Para P1 no hay nota
        $this->assertArrayNotHasKey($this->p1->id, $subjectRow->scores);

        // Para P2 sí hay nota
        $this->assertArrayHasKey($this->p2->id, $subjectRow->scores);
        $this->assertEquals(4.5, $subjectRow->scores[$this->p2->id]);

        // En la vista Blade report-card.blade.php:
        // {{ isset($row->scores[$period->id]) ? number_format($row->scores[$period->id], 1) : '-' }}
        // Como $row->scores[$this->p1->id] no existe, imprime '-' exactamente como se verificó.
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CASO 7 — FASE 4: Matrícula tardía no invalida ranking de P1
    // ─────────────────────────────────────────────────────────────────────────

    public function test_case_7_late_enrolled_student_does_not_invalidate_p1_ranking_for_whole_section(): void
    {
        // 1. Estudiante 1 regular con nota en P1
        $student1 = $this->createStudentWithEnrollment('RANK-1', 'Estudiante', 'Uno', '2026-01-16');

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $student1->id,
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->courseSubject->id,
            'subject_average'   => 4.5,
            'approval_status'   => 'APPROVED',
        ]);

        $summaryService = app(StudentSummaryService::class);

        // Mientras solo está el Estudiante 1, el ranking de P1 funciona
        $rankingsInitial = $summaryService->calculateSectionPeriodRankings($this->section->id, $this->p1->id);
        $this->assertEquals(1, $rankingsInitial[$student1->id]);

        // 2. Ingresa Estudiante 2 el 10 de mayo (sin notas en P1 porque P1 terminó el 31 de marzo)
        $student2 = $this->createStudentWithEnrollment('RANK-2', 'Estudiante', 'Dos', '2026-05-10');

        // 3. Volver a consultar el ranking de P1 de la sección
        $rankingsAfterLateEnrollment = $summaryService->calculateSectionPeriodRankings($this->section->id, $this->p1->id);

        // Fase 4: Como Student 2 no estaba matriculado durante P1 (wasEnrolledInPeriod === false),
        // no forma parte de la población esperada de P1. Por tanto, el ranking de P1 de la sección
        // se mantiene válido, asignando puesto 1 a Student 1 y null a Student 2.
        $this->assertEquals(1, $rankingsAfterLateEnrollment[$student1->id], 'Student 1 mantiene su puesto en P1');
        $this->assertNull($rankingsAfterLateEnrollment[$student2->id], 'Student 2 tiene puesto null en P1 porque no le aplicaba');

        // Verificar que la población total clasificada en P1 no incluye a Student 2
        $rankingTotalP1 = count(array_filter($rankingsAfterLateEnrollment, fn($pos) => !is_null($pos)));
        $this->assertEquals(1, $rankingTotalP1, 'La población clasificada en P1 es 1');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CASO 8 — NO TOCAR RESULTADOS FINALES TODAVÍA (Proteger matemática existente)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_case_8_grade_calculation_service_redistributes_weight_proportionally_when_periods_do_not_sum_100(): void
    {
        $calcService = app(GradeCalculationService::class);

        // Simular 3 PeriodResult correspondientes a P2 (25%), P3 (25%), P4 (25%)
        // Total peso evaluado = 75%
        $prP2 = new PeriodResult(['subject_average' => 4.0]);
        $prP2->setRelation('period', $this->p2); // 25%

        $prP3 = new PeriodResult(['subject_average' => 4.0]);
        $prP3->setRelation('period', $this->p3); // 25%

        $prP4 = new PeriodResult(['subject_average' => 4.0]);
        $prP4->setRelation('period', $this->p4); // 25%

        $collectionSame = collect([$prP2, $prP3, $prP4]);

        // Cálculo esperado:
        // weightedSum = (4.0 * 0.25) + (4.0 * 0.25) + (4.0 * 0.25) = 3.0
        // totalWeight = 75
        // resultado = (3.0 / 75) * 100 = 4.0
        $averageSame = $calcService->calculateFinalSubjectAverage($collectionSame);
        $this->assertEquals(4.0, $averageSame);

        // Con notas variadas: P2 = 3.0, P3 = 4.0, P4 = 5.0 (promedio simple debe ser 4.0)
        $prP2Var = new PeriodResult(['subject_average' => 3.0]);
        $prP2Var->setRelation('period', $this->p2);

        $prP3Var = new PeriodResult(['subject_average' => 4.0]);
        $prP3Var->setRelation('period', $this->p3);

        $prP4Var = new PeriodResult(['subject_average' => 5.0]);
        $prP4Var->setRelation('period', $this->p4);

        $collectionVar = collect([$prP2Var, $prP3Var, $prP4Var]);

        // weightedSum = (3.0*0.25) + (4.0*0.25) + (5.0*0.25) = 0.75 + 1.0 + 1.25 = 3.0
        // resultado = (3.0 / 75) * 100 = 4.0
        $averageVar = $calcService->calculateFinalSubjectAverage($collectionVar);
        $this->assertEquals(4.0, $averageVar);

        // Demuestra que GradeCalculationService ya tiene la matemática lista y no requerirá modificaciones
    }

    // ─────────────────────────────────────────────────────────────────────────
    // FASE 2 — REGLA wasEnrolledInPeriod(Period $period)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Requisito 1: Estudiante regular (2026-01-16)
     * Debe producir P1 -> true, P2 -> true, P3 -> true, P4 -> true.
     */
    public function test_case_9_was_enrolled_in_period_for_regular_student_returns_true_for_all_periods(): void
    {
        $student = $this->createStudentWithEnrollment('WENR-REG', 'Estudiante', 'Regular', '2026-01-16');

        $this->assertTrue($student->wasEnrolledInPeriod($this->p1), 'P1 debe ser true para matrícula del 16 de enero');
        $this->assertTrue($student->wasEnrolledInPeriod($this->p2), 'P2 debe ser true para matrícula del 16 de enero');
        $this->assertTrue($student->wasEnrolledInPeriod($this->p3), 'P3 debe ser true para matrícula del 16 de enero');
        $this->assertTrue($student->wasEnrolledInPeriod($this->p4), 'P4 debe ser true para matrícula del 16 de enero');
    }

    /**
     * Requisito 2: Estudiante matriculado durante P2 (2026-05-10)
     * Debe producir P1 -> false, P2 -> true, P3 -> true, P4 -> true.
     */
    public function test_case_10_was_enrolled_in_period_for_mid_p2_student_returns_false_for_p1_and_true_for_p2_p3_p4(): void
    {
        $student = $this->createStudentWithEnrollment('WENR-LATE', 'Estudiante', 'Tardío', '2026-05-10');

        $this->assertFalse($student->wasEnrolledInPeriod($this->p1), 'P1 debe ser false porque terminó el 2026-03-31 antes de la matrícula del 2026-05-10');
        $this->assertTrue($student->wasEnrolledInPeriod($this->p2), 'P2 debe ser true porque finaliza el 2026-06-15 posterior a la matrícula');
        $this->assertTrue($student->wasEnrolledInPeriod($this->p3), 'P3 debe ser true porque es posterior a la matrícula');
        $this->assertTrue($student->wasEnrolledInPeriod($this->p4), 'P4 debe ser true porque es posterior a la matrícula');
    }

    /**
     * Requisitos 3 y 4: Límites de fecha (inclusivo en end_date vs posterior a end_date)
     */
    public function test_case_11_was_enrolled_in_period_boundary_conditions_inclusive_limit_and_after_end_date(): void
    {
        // 3. Matrícula exactamente en el límite de P1 (2026-03-31)
        $studentBoundaryP1 = $this->createStudentWithEnrollment('WENR-BND1', 'Estudiante', 'LimiteP1', '2026-03-31');
        $this->assertTrue(
            $studentBoundaryP1->wasEnrolledInPeriod($this->p1),
            'Matrícula exactamente en period.end_date (2026-03-31) debe ser true (convención inclusiva <=)'
        );
        $this->assertTrue($studentBoundaryP1->wasEnrolledInPeriod($this->p2));

        // 4. Matrícula un día después de P1 (2026-04-01)
        $studentAfterP1 = $this->createStudentWithEnrollment('WENR-AFT1', 'Estudiante', 'DespuesP1', '2026-04-01');
        $this->assertFalse(
            $studentAfterP1->wasEnrolledInPeriod($this->p1),
            'Matrícula posterior a period.end_date (2026-04-01 > 2026-03-31) debe ser false para P1'
        );
        $this->assertTrue(
            $studentAfterP1->wasEnrolledInPeriod($this->p2),
            'Matrícula del 2026-04-01 debe ser true para P2 (2026-04-01 <= 2026-06-15)'
        );

        // Límite exacto de P2 (2026-06-15) y día después (2026-06-16)
        $studentBoundaryP2 = $this->createStudentWithEnrollment('WENR-BND2', 'Estudiante', 'LimiteP2', '2026-06-15');
        $this->assertFalse($studentBoundaryP2->wasEnrolledInPeriod($this->p1));
        $this->assertTrue($studentBoundaryP2->wasEnrolledInPeriod($this->p2));
        $this->assertTrue($studentBoundaryP2->wasEnrolledInPeriod($this->p3));

        $studentAfterP2 = $this->createStudentWithEnrollment('WENR-AFT2', 'Estudiante', 'DespuesP2', '2026-06-16');
        $this->assertFalse($studentAfterP2->wasEnrolledInPeriod($this->p1));
        $this->assertFalse($studentAfterP2->wasEnrolledInPeriod($this->p2));
        $this->assertTrue($studentAfterP2->wasEnrolledInPeriod($this->p3));
    }

    /**
     * Casos defensivos de seguridad: fechas nulas
     */
    public function test_case_12_was_enrolled_in_period_handles_null_dates_safely(): void
    {
        $enrollmentNull = new Enrollment(['enrollment_date' => null]);
        $this->assertFalse($enrollmentNull->wasEnrolledInPeriod($this->p1), 'Enrollment con enrollment_date null debe retornar false');

        $enrollmentValid = new Enrollment(['enrollment_date' => '2026-01-16']);
        $periodNullEnd = new Period(['end_date' => null]);
        $this->assertFalse($enrollmentValid->wasEnrolledInPeriod($periodNullEnd), 'Period con end_date null debe retornar false');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // FASE 3 — REGLA EN FinalSubjectResultService
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Fase 3 - Requisito 3: Estudiante tardío sigue exigiendo los períodos que sí le aplican (como P2).
     * Si falta el PeriodResult de P2, la consolidación DEBE fallar indicando que falta Periodo 2.
     * Esto demuestra que no se convierte un período faltante en opcional arbitrariamente.
     */
    public function test_case_13_late_enrolled_student_still_requires_applicable_periods_such_as_p2(): void
    {
        // Estudiante matriculado el 10 de mayo de 2026 (P2 finaliza el 15 de junio, por lo que P2 le APLICA)
        $lateStudentMissingP2 = $this->createStudentWithEnrollment('LATE-NOP2', 'Marcos', 'Perez', '2026-05-10');

        // Cerrar P1 administrativamente (sin notas)
        PeriodClosing::create([
            'institution_id'          => $this->institution->id,
            'period_id'               => $this->p1->id,
            'closed_by'               => $this->adminUser->id,
            'closed_at'               => '2026-03-31 18:00:00',
            'total_students'          => 0,
            'total_results_generated' => 0,
            'grades_closed'           => true,
            'recoveries_enabled'      => true,
        ]);

        // Cerrar P2 administrativamente SIN notas para este estudiante
        $this->p2->update(['status' => 'CLOSED']);
        PeriodClosing::create([
            'institution_id'          => $this->institution->id,
            'period_id'               => $this->p2->id,
            'closed_by'               => $this->adminUser->id,
            'closed_at'               => '2026-06-15 18:00:00',
            'total_students'          => 1,
            'total_results_generated' => 0,
            'grades_closed'           => true,
            'recoveries_enabled'      => true,
        ]);

        // Cursó P3 y P4
        $gradeService = app(GradeService::class);
        $closingService = app(PeriodClosingService::class);

        // P3
        $this->p3->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP3 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p3->id,
            'name'             => 'P3 Actividad',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP3, [['enrollment_id' => $lateStudentMissingP2->id, 'value' => 4.0]], $this->teacherUser->id, $this->institution->id);
        $closingService->close($this->p3->id, $this->adminUser->id);

        // P4
        $this->p4->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP4 = Activity::create([
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p4->id,
            'name'             => 'P4 Actividad',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP4, [['enrollment_id' => $lateStudentMissingP2->id, 'value' => 4.5]], $this->teacherUser->id, $this->institution->id);
        $closingService->close($this->p4->id, $this->adminUser->id);

        $finalSubjectService = app(FinalSubjectResultService::class);

        // Debe fallar exigiendo P2, NO P1
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('No existe resultado de periodo para el periodo Periodo 2.');

        $finalSubjectService->calculateForStudentAndSubject($lateStudentMissingP2->id, $this->courseSubject->id);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // FASE 4 — RANKING POR PERÍODO (StudentSummaryService)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Prueba 2: Matrícula tardía sí participa en P2 (si le falta P2, invalida; si tiene P2, clasifica).
     */
    public function test_case_14_late_enrolled_student_participates_in_p2_and_invalidates_if_incomplete_or_ranks_if_complete(): void
    {
        $summaryService = app(StudentSummaryService::class);

        // 1. Estudiante A regular (2026-01-16) con nota en P2
        $studentA = $this->createStudentWithEnrollment('RNK-P2-A', 'Estudiante', 'A', '2026-01-16');
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $studentA->id,
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->courseSubject->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        // 2. Estudiante B tardío (2026-05-10): P2 finaliza el 15 de junio, por lo que P2 SÍ LE APLICA
        $studentB = $this->createStudentWithEnrollment('RNK-P2-B', 'Estudiante', 'B', '2026-05-10');

        // Escenario A: Student B NO tiene resultado en P2
        // Debe invalidar el ranking de P2 para toda la sección
        $rankingsMissingB = $summaryService->calculateSectionPeriodRankings($this->section->id, $this->p2->id);
        $this->assertNull($rankingsMissingB[$studentA->id], 'Ranking de P2 debe ser nulo porque Student B (aplicable) no tiene notas');
        $this->assertNull($rankingsMissingB[$studentB->id]);

        // Escenario B: Student B obtiene su resultado en P2 (nota 4.8)
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $studentB->id,
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->courseSubject->id,
            'subject_average'   => 4.8,
            'approval_status'   => 'APPROVED',
        ]);

        $rankingsComplete = $summaryService->calculateSectionPeriodRankings($this->section->id, $this->p2->id);
        $this->assertEquals(1, $rankingsComplete[$studentB->id], 'Student B (4.8) debe ser puesto 1');
        $this->assertEquals(2, $rankingsComplete[$studentA->id], 'Student A (4.0) debe ser puesto 2');

        $totalRankedP2 = count(array_filter($rankingsComplete, fn($pos) => !is_null($pos)));
        $this->assertEquals(2, $totalRankedP2, 'La población clasificada de P2 incluye a ambos estudiantes');
    }

    /**
     * Prueba 3: Estudiante regular incompleto sigue invalidando el ranking de su período.
     */
    public function test_case_15_regular_student_incomplete_in_p1_continues_to_invalidate_p1_ranking(): void
    {
        $summaryService = app(StudentSummaryService::class);

        // Estudiante 1 regular con nota en P1
        $student1 = $this->createStudentWithEnrollment('RNK-P1-R1', 'Regular', 'Completo', '2026-01-16');
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $student1->id,
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->courseSubject->id,
            'subject_average'   => 4.5,
            'approval_status'   => 'APPROVED',
        ]);

        // Estudiante 2 regular que NO tiene nota en P1 (aplicable pero incompleto)
        $student2 = $this->createStudentWithEnrollment('RNK-P1-R2', 'Regular', 'Incompleto', '2026-01-16');

        // Estudiante 3 tardío (2026-05-10) al que P1 no le aplica
        $student3 = $this->createStudentWithEnrollment('RNK-P1-L3', 'Tardio', 'Mayo', '2026-05-10');

        $rankings = $summaryService->calculateSectionPeriodRankings($this->section->id, $this->p1->id);

        // Debido a que Student 2 era regular (aplicable) y le falta P1, el ranking de P1 DEBE ser inválido para todos
        $this->assertNull($rankings[$student1->id], 'Student 1 debe tener ranking null por compañero regular incompleto');
        $this->assertNull($rankings[$student2->id], 'Student 2 debe tener ranking null');
        $this->assertNull($rankings[$student3->id], 'Student 3 debe tener ranking null');
    }

    /**
     * Prueba 4: Asignación determinista de puestos únicos bajo H-RANK-02.
     */
    public function test_case_16_standard_competition_ranking_preserves_position_assignment_and_ties(): void
    {
        $summaryService = app(StudentSummaryService::class);

        // Crear 3 estudiantes con notas que generen empate en el primer puesto
        $st1 = $this->createStudentWithEnrollment('TIE-1', 'Empate', 'Uno', '2026-01-16');
        $st2 = $this->createStudentWithEnrollment('TIE-2', 'Empate', 'Dos', '2026-01-16');
        $st3 = $this->createStudentWithEnrollment('TIE-3', 'Tercero', 'Tres', '2026-01-16');

        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st1->id, 'period_id' => $this->p1->id, 'course_subject_id' => $this->courseSubject->id, 'subject_average' => 4.8, 'approval_status' => 'APPROVED']);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st2->id, 'period_id' => $this->p1->id, 'course_subject_id' => $this->courseSubject->id, 'subject_average' => 4.8, 'approval_status' => 'APPROVED']);
        PeriodResult::create(['institution_id' => $this->institution->id, 'enrollment_id' => $st3->id, 'period_id' => $this->p1->id, 'course_subject_id' => $this->courseSubject->id, 'subject_average' => 4.0, 'approval_status' => 'APPROVED']);

        $rankings = $summaryService->calculateSectionPeriodRankings($this->section->id, $this->p1->id);

        $this->assertEquals(2, $rankings[$st1->id], 'Estudiante Uno queda en puesto 2 por desempate alfabético');
        $this->assertEquals(1, $rankings[$st2->id], 'Estudiante Dos queda en puesto 1 por desempate alfabético');
        $this->assertEquals(3, $rankings[$st3->id], 'Siguiente posición consecutiva debe ser 3');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // FASE 5A — AUDITORÍA Y REPRODUCCIÓN EN PeriodClosingService
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Caso 1: Estudiante regular incompleto.
     * Si un estudiante estaba matriculado antes de finalizar P1 y le falta nota,
     * el cierre de P1 debe ser bloqueado con ValidationException.
     */
    public function test_case_17_case_1_period_closing_fails_when_regular_applicable_student_is_missing_grades(): void
    {
        $this->p1->update(['status' => 'ACTIVE']);

        $regularStudent = $this->createStudentWithEnrollment('REG-CLS1', 'Estudiante', 'Regular', '2026-01-16');

        $actP1 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p1->id,
            'name'             => 'Examen P1',
            'type'             => 'EVALUATION',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $closingService = app(PeriodClosingService::class);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("no tiene nota para la actividad 'Examen P1'");

        $closingService->close($this->p1->id, $this->adminUser->id);
    }

    /**
     * Caso 2: Estudiante tardío después de P1.
     * Estudiante A (regular) tiene sus notas de P1 completas.
     * Estudiante B se matricula el 2026-05-10 (P1 terminó el 2026-03-31, P1 no le aplicaba).
     * PeriodClosingService excluye a B de la población requerida de P1
     * permitiendo cerrar P1 exitosamente, y registrando total_students = 1.
     */
    public function test_case_18_case_2_period_closing_succeeds_when_late_student_has_no_grades_for_prior_period(): void
    {
        $this->p1->update(['status' => 'ACTIVE']);

        $studentA = $this->createStudentWithEnrollment('LATE-CLS-A', 'Estudiante', 'A', '2026-01-16');

        $actP1 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p1->id,
            'name'             => 'Examen P1',
            'type'             => 'EVALUATION',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $gradeService = app(GradeService::class);
        $gradeService->bulkStore($actP1, [['enrollment_id' => $studentA->id, 'value' => 4.5]], $this->teacherUser->id, $this->institution->id);

        $studentB = $this->createStudentWithEnrollment('LATE-CLS-B', 'Estudiante', 'B', '2026-05-10');

        $closingService = app(PeriodClosingService::class);

        $result = $closingService->close($this->p1->id, $this->adminUser->id);

        $this->assertEquals('CLOSED', $this->p1->fresh()->status);
        $this->assertNotNull($result['period_closing']);
        $this->assertEquals(1, $result['total_students'], 'total_students en resultado debe ser 1 (solo estudiante aplicable A)');

        $closing = PeriodClosing::where('period_id', $this->p1->id)->first();
        $this->assertNotNull($closing);
        $this->assertEquals(1, $closing->total_students, 'PeriodClosing::total_students en BD debe ser 1');
    }

    /**
     * Caso 3: Estudiante matriculado durante P2.
     * Estudiante matriculado el 2026-05-10 (P2 finaliza el 2026-06-15, P2 SÍ le aplica).
     * El estudiante no tiene notas en P2.
     * El cierre de P2 DEBE ser bloqueado porque el período sí le aplicaba.
     */
    public function test_case_19_case_3_period_closing_fails_when_mid_period_enrolled_student_is_missing_grades_for_applicable_period(): void
    {
        $this->assertEquals('ACTIVE', $this->p2->status);

        $lateStudent = $this->createStudentWithEnrollment('MID-CLS-B', 'Estudiante', 'EnP2', '2026-05-10');

        $actP2 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'Taller P2',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $closingService = app(PeriodClosingService::class);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("El estudiante {$lateStudent->student->user->full_name} (ID: {$lateStudent->id}) no tiene nota para la actividad 'Taller P2'");

        $closingService->close($this->p2->id, $this->adminUser->id);
    }

    /**
     * Caso 4: Población completa y coherencia de total_students en P2.
     * En P2 (termina 2026-06-15), tanto el estudiante regular A (2026-01-16)
     * como el tardío B (2026-05-10) aplican al período.
     * Al tener ambos sus notas completas, el cierre de P2 se completa con éxito
     * y registra total_students = 2.
     */
    public function test_case_20_case_4_period_closing_records_full_applicable_population_for_p2(): void
    {
        $this->assertEquals('ACTIVE', $this->p2->status);

        $studentA = $this->createStudentWithEnrollment('POB-CLS-A', 'Estudiante', 'A', '2026-01-16');
        $studentB = $this->createStudentWithEnrollment('POB-CLS-B', 'Estudiante', 'B', '2026-05-10');

        $actP2 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'Evaluación P2',
            'type'             => 'EVALUATION',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $gradeService = app(GradeService::class);
        $gradeService->bulkStore($actP2, [
            ['enrollment_id' => $studentA->id, 'value' => 4.2],
            ['enrollment_id' => $studentB->id, 'value' => 4.8],
        ], $this->teacherUser->id, $this->institution->id);

        $closingService = app(PeriodClosingService::class);

        $result = $closingService->close($this->p2->id, $this->adminUser->id);

        $this->assertEquals('CLOSED', $this->p2->fresh()->status);
        $this->assertNotNull($result['period_closing']);
        $this->assertEquals(2, $result['total_students'], 'total_students en resultado debe ser 2 (ambos aplican en P2)');
        $this->assertEquals(2, $result['period_results_generated']);

        $closing = PeriodClosing::where('period_id', $this->p2->id)->first();
        $this->assertNotNull($closing);
        $this->assertEquals(2, $closing->total_students, 'PeriodClosing::total_students en BD debe ser 2');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // FASE 6A — AUDITORÍA INTEGRAL DEL FLUJO DE MATRÍCULA TARDÍA
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Prueba Integral de Flujo Completo:
     * - Creación de estudiante regular (2026-01-16) y estudiante tardío (2026-05-10).
     * - P1: solo aplica al regular. Cierre P1 exitoso con total_students = 1.
     * - P1 ranking: regular en puesto 1, tardío en puesto null.
     * - P2: aplica a ambos. Cierre P2 exitoso con total_students = 2.
     * - P2 ranking: ambos clasificados.
     * - P3: aplica a ambos. Cierre P3 exitoso con total_students = 2.
     * - P4: aplica a ambos. Cierre P4 exitoso con total_students = 2.
     * - FinalSubjectResult: regular requiere 4 períodos; tardío requiere 3 períodos (P2, P3, P4).
     * - FinalResult: ambos generan resultado anual y promoción correctamente.
     * - Ranking anual de sección: ambos clasificados.
     * - Boletín de calificaciones: P1 muestra '-' para tardío; P2-P4 y Definitiva muestran notas.
     */
    public function test_case_21_end_to_end_lifecycle_for_late_enrolled_student_across_all_periods_and_final_results(): void
    {
        $gradeService = app(GradeService::class);
        $closingService = app(PeriodClosingService::class);
        $summaryService = app(StudentSummaryService::class);
        $finalSubjectService = app(FinalSubjectResultService::class);
        $finalResultService = app(FinalResultService::class);
        $dataBuilder = app(ReportDataBuilder::class);

        // 1. Estudiantes
        $regularStudent = $this->createStudentWithEnrollment('E2E-REG', 'Carlos', 'Regular', '2026-01-16');
        $lateStudent = $this->createStudentWithEnrollment('E2E-LATE', 'Sofia', 'Tardia', '2026-05-10');

        // 2. PERIODO 1 (2026-01-15 -> 2026-03-31)
        $this->p1->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP1 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p1->id,
            'name'             => 'P1 Examen',
            'type'             => 'EVALUATION',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        // Solo calificar al regular (late student no estaba matriculado)
        $gradeService->bulkStore($actP1, [['enrollment_id' => $regularStudent->id, 'value' => 4.0]], $this->teacherUser->id, $this->institution->id);

        $resultP1 = $closingService->close($this->p1->id, $this->adminUser->id);
        $this->assertEquals('CLOSED', $this->p1->fresh()->status);
        $this->assertEquals(1, $resultP1['total_students'], 'Población P1 = 1');
        $this->assertEquals(1, PeriodResult::where('period_id', $this->p1->id)->count(), 'Solo resultado de regular');

        // Ranking P1
        $rankingsP1 = $summaryService->calculateSectionPeriodRankings($this->section->id, $this->p1->id);
        $this->assertEquals(1, $rankingsP1[$regularStudent->id]);
        $this->assertNull($rankingsP1[$lateStudent->id]);

        // 3. PERIODO 2 (2026-04-01 -> 2026-06-15)
        $this->p2->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP2 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'P2 Examen',
            'type'             => 'EVALUATION',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        // Calificar a ambos
        $gradeService->bulkStore($actP2, [
            ['enrollment_id' => $regularStudent->id, 'value' => 4.0],
            ['enrollment_id' => $lateStudent->id, 'value' => 5.0],
        ], $this->teacherUser->id, $this->institution->id);

        $resultP2 = $closingService->close($this->p2->id, $this->adminUser->id);
        $this->assertEquals('CLOSED', $this->p2->fresh()->status);
        $this->assertEquals(2, $resultP2['total_students'], 'Población P2 = 2');

        // Ranking P2
        $rankingsP2 = $summaryService->calculateSectionPeriodRankings($this->section->id, $this->p2->id);
        $this->assertEquals(1, $rankingsP2[$lateStudent->id], 'Sofia (5.0) puesto 1');
        $this->assertEquals(2, $rankingsP2[$regularStudent->id], 'Carlos (4.0) puesto 2');

        // 4. PERIODO 3 (2026-06-16 -> 2026-08-31)
        $this->p3->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP3 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p3->id,
            'name'             => 'P3 Examen',
            'type'             => 'EVALUATION',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP3, [
            ['enrollment_id' => $regularStudent->id, 'value' => 4.0],
            ['enrollment_id' => $lateStudent->id, 'value' => 4.5],
        ], $this->teacherUser->id, $this->institution->id);

        $resultP3 = $closingService->close($this->p3->id, $this->adminUser->id);
        $this->assertEquals('CLOSED', $this->p3->fresh()->status);
        $this->assertEquals(2, $resultP3['total_students']);

        // 5. PERIODO 4 (2026-09-01 -> 2026-11-30)
        $this->p4->update(['status' => 'ACTIVE', 'is_active' => true]);
        $actP4 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p4->id,
            'name'             => 'P4 Examen',
            'type'             => 'EVALUATION',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);
        $gradeService->bulkStore($actP4, [
            ['enrollment_id' => $regularStudent->id, 'value' => 4.0],
            ['enrollment_id' => $lateStudent->id, 'value' => 4.5],
        ], $this->teacherUser->id, $this->institution->id);

        $resultP4 = $closingService->close($this->p4->id, $this->adminUser->id);
        $this->assertEquals('CLOSED', $this->p4->fresh()->status);
        $this->assertEquals(2, $resultP4['total_students']);

        // 6. FINAL SUBJECT RESULTS
        $finalSubjRegular = $finalSubjectService->calculateForStudentAndSubject($regularStudent->id, $this->courseSubject->id);
        $this->assertEquals(4.0, $finalSubjRegular->final_average);
        $this->assertEquals('APPROVED', $finalSubjRegular->approval_status);

        $finalSubjLate = $finalSubjectService->calculateForStudentAndSubject($lateStudent->id, $this->courseSubject->id);
        // P2 (5.0), P3 (4.5), P4 (4.5) => (5.0*0.25 + 4.5*0.25 + 4.5*0.25) / 0.75 = 3.5 / 0.75 = 4.67
        $this->assertEquals(4.67, $finalSubjLate->final_average);
        $this->assertEquals('APPROVED', $finalSubjLate->approval_status);

        // 7. FINAL RESULTS (Anual)
        $finalResRegular = $finalResultService->calculateForStudent($regularStudent, calculateRanking: false);
        $this->assertEquals(4.0, $finalResRegular->final_average);
        $this->assertTrue($finalResRegular->is_promoted);

        $finalResLate = $finalResultService->calculateForStudent($lateStudent, calculateRanking: false);
        $this->assertEquals(4.67, $finalResLate->final_average);
        $this->assertTrue($finalResLate->is_promoted);

        // Ranking anual de sección
        $finalResultService->calculateRanking($this->section->id);
        $this->assertEquals(1, $finalResLate->fresh()->ranking_position);
        $this->assertEquals(2, $finalResRegular->fresh()->ranking_position);

        // 8. BOLETÍN (ReportCard)
        $reportDataPeriod = $dataBuilder->buildReportData($lateStudent, $this->p2, ReportType::PERIOD);
        $rowP2 = $reportDataPeriod->subjects->first();
        $this->assertArrayNotHasKey($this->p1->id, $rowP2->scores, 'P1 no tiene nota en reporte P2');
        $this->assertEquals(5.0, $rowP2->scores[$this->p2->id]);

        $reportDataFinal = $dataBuilder->buildReportData($lateStudent, null, ReportType::FINAL);
        $rowFinal = $reportDataFinal->subjects->first();
        $this->assertArrayNotHasKey($this->p1->id, $rowFinal->scores, 'P1 no tiene nota en reporte final');
        $this->assertEquals(5.0, $rowFinal->scores[$this->p2->id]);
        $this->assertEquals(4.5, $rowFinal->scores[$this->p3->id]);
        $this->assertEquals(4.5, $rowFinal->scores[$this->p4->id]);
        $this->assertEquals(4.67, $rowFinal->finalScore);

        // Renderizado Blade
        $html = view('reports.report-card', ['data' => $reportDataFinal])->render();
        $this->assertStringContainsString('Sofia Tardia', $html);
        $this->assertStringContainsString('4.67', $html);
        $this->assertStringContainsString('-', $html); // Representación de P1
    }

    /**
     * Protección de regular: Regular incompleto en P2 queda bloqueado en cierre.
     */
    public function test_case_22_regular_student_missing_p2_remains_blocked_in_closing(): void
    {
        $this->p2->update(['status' => 'ACTIVE', 'is_active' => true]);

        $regularStudent = $this->createStudentWithEnrollment('PROT-REG2', 'Pedro', 'Incompleto', '2026-01-16');

        $actP2 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'Taller P2',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $closingService = app(PeriodClosingService::class);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("El estudiante Pedro Incompleto (ID: {$regularStudent->id}) no tiene nota para la actividad 'Taller P2'");
        $closingService->close($this->p2->id, $this->adminUser->id);
    }

    /**
     * Protección de regular: Regular sin PeriodResult aplicable queda bloqueado en FinalSubjectResult.
     */
    public function test_case_23_regular_student_without_applicable_period_result_is_blocked_in_final_subject_result(): void
    {
        $this->p2->update(['status' => 'CLOSED']);
        $this->p3->update(['status' => 'CLOSED']);
        $this->p4->update(['status' => 'CLOSED']);

        $regularStudent = $this->createStudentWithEnrollment('PROT-REG-NO-P2', 'Ana', 'SinP2', '2026-01-16');

        // Tiene PeriodResult en P1
        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $regularStudent->id,
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->courseSubject->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);
        // Pero no tiene P2 (el cual le aplica)

        $finalSubjectService = app(FinalSubjectResultService::class);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('No existe resultado de periodo para el periodo Periodo 2.');
        $finalSubjectService->calculateForStudentAndSubject($regularStudent->id, $this->courseSubject->id);
    }

    /**
     * Auditoría y reproducción de hallazgo en Actividades/Calificaciones (Punto B):
     * Demuestra que AcademicAssignment::getEnrollments($periodId) devuelve todos los
     * estudiantes activos de la sección para materias regulares sin filtrar por wasEnrolledInPeriod.
     * Como resultado, ActivityGradebookService::getGradebook($activityP1) incluye al estudiante
     * matriculado después de P1 en el listado de la actividad con nota null.
     */
    public function test_case_24_audit_academic_assignment_get_enrollments_unmodified_but_gradebook_filters(): void
    {
        $regularStudent = $this->createStudentWithEnrollment('AUD-REG', 'Juan', 'Regular', '2026-01-16');
        $lateStudent = $this->createStudentWithEnrollment('AUD-LATE', 'Sofia', 'Tardia', '2026-05-10');

        $actP1 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p1->id,
            'name'             => 'Actividad P1',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        // Invocación directa a getEnrollments($periodId) para la asignación regular:
        // Confirma explícitamente que getEnrollments() NO fue modificado y sigue devolviendo la matrícula
        $enrollmentsInP1 = $this->assignment->getEnrollments($this->p1->id);
        $this->assertTrue($enrollmentsInP1->pluck('id')->contains($lateStudent->id), 'AcademicAssignment::getEnrollments() permanece sin modificar');

        // En cambio, en el gradebook de la actividad, la población SÍ se filtra correctamente:
        $gradebookService = app(ActivityGradebookService::class);
        $gradebook = $gradebookService->getGradebook($actP1);

        $gradebookStudentIds = collect($gradebook['students'])->pluck('enrollment_id');
        $this->assertTrue($gradebookStudentIds->contains($regularStudent->id), 'El regular sí aparece');
        $this->assertFalse($gradebookStudentIds->contains($lateStudent->id), 'El estudiante tardío fue excluido del gradebook de P1');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // FASE 6B-B — CORRECCIÓN MÍNIMA Y FOCALIZADA DEL HALLAZGO FUNCIONAL
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Test 1 y 2: Visualización en Gradebook.
     * P1: regular aparece, tardío NO aparece.
     * P2: tardío SÍ aparece.
     */
    public function test_case_25_gradebook_excludes_late_student_from_p1_and_includes_in_p2(): void
    {
        $regularStudent = $this->createStudentWithEnrollment('GB-REG', 'Carlos', 'Regular', '2026-01-16');
        $lateStudent = $this->createStudentWithEnrollment('GB-LATE', 'Sofia', 'Tardia', '2026-05-10');

        $actP1 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p1->id,
            'name'             => 'Taller 1 P1',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $actP2 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'Taller 1 P2',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $gradebookService = app(ActivityGradebookService::class);

        // Gradebook P1:
        $gradebookP1 = $gradebookService->getGradebook($actP1);
        $studentsP1 = collect($gradebookP1['students']);
        $this->assertNotNull($studentsP1->firstWhere('enrollment_id', $regularStudent->id), 'Regular aparece en P1');
        $this->assertNull($studentsP1->firstWhere('enrollment_id', $lateStudent->id), 'Tardío NO aparece en Gradebook de P1');

        // Gradebook P2:
        $gradebookP2 = $gradebookService->getGradebook($actP2);
        $studentsP2 = collect($gradebookP2['students']);
        $this->assertNotNull($studentsP2->firstWhere('enrollment_id', $lateStudent->id), 'Tardío SÍ aparece en Gradebook de P2');
    }

    /**
     * Test 3 y 4: Rechazo de guardado de notas para estudiante tardío en P1.
     * GradeService::bulkStore() y ActivityGradebookService::saveGradebook() rechazan la operación
     * y no dejan registros en la BD.
     */
    public function test_case_26_grade_services_reject_saving_grades_for_late_student_in_p1(): void
    {
        $this->p1->update(['status' => 'ACTIVE', 'is_active' => true]);

        $lateStudent = $this->createStudentWithEnrollment('REJ-LATE', 'Sofia', 'Tardia', '2026-05-10');

        $actP1 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p1->id,
            'name'             => 'Quiz P1',
            'type'             => 'EVALUATION',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $gradeService = app(GradeService::class);

        // Intento 1: Guardar vía GradeService::bulkStore() -> debe rechazarse
        try {
            $gradeService->bulkStore(
                $actP1,
                [['enrollment_id' => $lateStudent->id, 'value' => 4.5]],
                $this->teacherUser->id,
                $this->institution->id
            );
            $this->fail('GradeService::bulkStore debió lanzar ValidationException');
        } catch (ValidationException $e) {
            $this->assertTrue(isset($e->errors()['enrollments']));
        }
        $this->assertFalse(Grade::where('enrollment_id', $lateStudent->id)->where('activity_id', $actP1->id)->exists(), 'Grade no existe tras rechazo en GradeService');

        // Intento 2: Guardar vía ActivityGradebookService::saveGradebook() -> debe rechazarse
        $gradebookService = app(ActivityGradebookService::class);
        try {
            $gradebookService->saveGradebook(
                $actP1,
                [['enrollment_id' => $lateStudent->id, 'value' => 4.9]],
                $this->teacherUser->id
            );
            $this->fail('ActivityGradebookService::saveGradebook debió lanzar ValidationException');
        } catch (ValidationException $e) {
            $this->assertTrue(isset($e->errors()['grades']));
        }
        $this->assertFalse(Grade::where('enrollment_id', $lateStudent->id)->where('activity_id', $actP1->id)->exists(), 'Grade no existe tras rechazo en saveGradebook');
    }

    /**
     * Test 6 y 7: Tardío puede guardar y modificar notas en P2 (período aplicable).
     */
    public function test_case_27_late_student_can_save_and_modify_grades_in_applicable_p2(): void
    {
        $this->p2->update(['status' => 'ACTIVE', 'is_active' => true]);

        $lateStudent = $this->createStudentWithEnrollment('P2-OK-LATE', 'Sofia', 'Tardia', '2026-05-10');

        $actP2 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'Examen P2',
            'type'             => 'EVALUATION',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $gradeService = app(GradeService::class);

        // Guardar nota inicial en P2
        $gradeService->bulkStore(
            $actP2,
            [['enrollment_id' => $lateStudent->id, 'value' => 4.8]],
            $this->teacherUser->id,
            $this->institution->id
        );

        $grade = Grade::where('enrollment_id', $lateStudent->id)->where('activity_id', $actP2->id)->first();
        $this->assertNotNull($grade);
        $this->assertEquals(4.8, (float) $grade->value);

        // Modificar nota en P2 vía saveGradebook
        $gradebookService = app(ActivityGradebookService::class);
        $gradebookService->saveGradebook(
            $actP2,
            [['enrollment_id' => $lateStudent->id, 'value' => 5.0]],
            $this->teacherUser->id
        );

        $this->assertEquals(5.0, (float) $grade->fresh()->value);
    }

    /**
     * Test 8: Regular puede guardar y modificar notas en P1 y P2 normalmente.
     */
    public function test_case_28_regular_student_can_save_and_modify_grades_in_p1_and_p2(): void
    {
        $this->p1->update(['status' => 'ACTIVE', 'is_active' => true]);
        $this->p2->update(['status' => 'ACTIVE', 'is_active' => true]);

        $regularStudent = $this->createStudentWithEnrollment('REG-CAL', 'Mateo', 'Regular', '2026-01-16');

        $actP1 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p1->id,
            'name'             => 'P1 Act',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $actP2 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p2->id,
            'name'             => 'P2 Act',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $gradeService = app(GradeService::class);
        $gradebookService = app(ActivityGradebookService::class);

        // Guardar
        $gradeService->bulkStore($actP1, [['enrollment_id' => $regularStudent->id, 'value' => 3.9]], $this->teacherUser->id, $this->institution->id);
        $gradeService->bulkStore($actP2, [['enrollment_id' => $regularStudent->id, 'value' => 4.2]], $this->teacherUser->id, $this->institution->id);

        $this->assertEquals(3.9, (float) Grade::where('enrollment_id', $regularStudent->id)->where('activity_id', $actP1->id)->value('value'));
        $this->assertEquals(4.2, (float) Grade::where('enrollment_id', $regularStudent->id)->where('activity_id', $actP2->id)->value('value'));

        // Modificar
        $gradebookService->saveGradebook($actP1, [['enrollment_id' => $regularStudent->id, 'value' => 4.5]], $this->teacherUser->id);
        $this->assertEquals(4.5, (float) Grade::where('enrollment_id', $regularStudent->id)->where('activity_id', $actP1->id)->value('value'));
    }

    /**
     * Test 9: Período cerrado continúa bloqueando para cualquier estudiante.
     */
    public function test_case_29_period_closed_continues_to_block_grade_saving_for_all_students(): void
    {
        $this->p1->update(['status' => 'CLOSED', 'is_active' => true]);

        $regularStudent = $this->createStudentWithEnrollment('CLS-REG', 'Carlos', 'Regular', '2026-01-16');
        $lateStudent = $this->createStudentWithEnrollment('CLS-LATE', 'Sofia', 'Tardia', '2026-05-10');

        $actP1 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p1->id,
            'name'             => 'Act P1 Cerrada',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $gradeService = app(GradeService::class);

        // Regular bloqueado por período cerrado
        try {
            $gradeService->bulkStore($actP1, [['enrollment_id' => $regularStudent->id, 'value' => 4.0]], $this->teacherUser->id, $this->institution->id);
            $this->fail('Debería haber lanzado ValidationException');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('El periodo académico está inactivo o cerrado.', $e->getMessage());
        }

        // Tardío bloqueado por período cerrado
        try {
            $gradeService->bulkStore($actP1, [['enrollment_id' => $lateStudent->id, 'value' => 4.0]], $this->teacherUser->id, $this->institution->id);
            $this->fail('Debería haber lanzado ValidationException');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('El periodo académico está inactivo o cerrado.', $e->getMessage());
        }

        $this->assertEquals(0, Grade::where('activity_id', $actP1->id)->count());
    }

    /**
     * Test 5: No se puede modificar una nota existente de P1 para un estudiante tardío.
     * Si existiese un Grade en BD, intentar modificarlo (4.5 -> 4.9) mediante bulkStore o saveGradebook
     * es rechazado y el valor original permanece intacto.
     */
    public function test_case_30_modifying_existing_grade_for_late_student_in_p1_is_rejected(): void
    {
        $this->p1->update(['status' => 'ACTIVE', 'is_active' => true]);

        $lateStudent = $this->createStudentWithEnrollment('MOD-LATE', 'Sofia', 'Tardia', '2026-05-10');

        $actP1 = Activity::create([
            'institution_id'   => $this->institution->id,
            'assignment_id'    => $this->assignment->id,
            'period_id'        => $this->p1->id,
            'name'             => 'Quiz P1 Existente',
            'type'             => 'EVALUATION',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        // Situación controlada: existe una nota inicial previa con valor 4.5
        $grade = Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $lateStudent->id,
            'activity_id'    => $actP1->id,
            'value'          => 4.5,
            'graded_by'      => $this->teacherUser->id,
        ]);

        $gradeService = app(GradeService::class);
        $gradebookService = app(ActivityGradebookService::class);

        // Intento de modificar vía GradeService::bulkStore (4.5 -> 4.9)
        try {
            $gradeService->bulkStore(
                $actP1,
                [['enrollment_id' => $lateStudent->id, 'value' => 4.9]],
                $this->teacherUser->id,
                $this->institution->id
            );
            $this->fail('bulkStore debió rechazar la modificación');
        } catch (ValidationException $e) {
            $this->assertTrue(isset($e->errors()['enrollments']));
        }
        $this->assertEquals(4.5, (float) $grade->fresh()->value, 'El valor original permanece intacto tras intento con bulkStore');

        // Intento de modificar vía ActivityGradebookService::saveGradebook (4.5 -> 5.0)
        try {
            $gradebookService->saveGradebook(
                $actP1,
                [['enrollment_id' => $lateStudent->id, 'value' => 5.0]],
                $this->teacherUser->id
            );
            $this->fail('saveGradebook debió rechazar la modificación');
        } catch (ValidationException $e) {
            $this->assertTrue(isset($e->errors()['grades']));
        }
        $this->assertEquals(4.5, (float) $grade->fresh()->value, 'El valor original permanece intacto tras intento con saveGradebook');
    }
}

