<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Recovery;
use App\Models\RotationGroup;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\PeriodResultService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PeriodResultOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function createBaseSetup(int $studentsCount = 5): array
    {
        $institution = Institution::create(['name' => 'Colegio Test P2', 'is_active' => true]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Tradicional 0 a 5',
            'type' => 'QUANTITATIVE',
            'min_value' => 0.0,
            'max_value' => 5.0,
            'passing_score' => 3.0,
            'decimal_places' => 2,
            'is_active' => true,
        ]);

        GradingScale::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'BAJO',
            'min_score' => 0.0,
            'max_score' => 2.99,
            'is_passing' => false,
        ]);

        GradingScale::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'BASICO',
            'min_score' => 3.0,
            'max_score' => 3.99,
            'is_passing' => true,
        ]);

        GradingScale::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'ALTO',
            'min_score' => 4.0,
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

        $period = Period::create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'name' => 'Periodo 1',
            'number' => 1,
            'percentage' => 25,
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);

        $course = Course::create([
            'institution_id' => $institution->id,
            'name' => 'Noveno',
            'level' => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active' => true,
        ]);

        $section = Section::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'academic_year_id' => $academicYear->id,
            'name' => '9-A',
            'is_active' => true,
        ]);

        $teacherUser = User::factory()->create(['institution_id' => $institution->id]);
        $teacher = Teacher::create([
            'institution_id' => $institution->id,
            'user_id' => $teacherUser->id,
            'document' => '99887766',
            'is_active' => true,
        ]);

        $area = \App\Models\Area::create(['institution_id' => $institution->id, 'name' => 'Ciencias Exactas', 'is_active' => true]);
        $subject = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Matemáticas', 'code' => 'MAT9', 'is_active' => true]);
        $courseSubject = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'subject_id' => $subject->id,
            'weekly_hours' => 4,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        $assignment = AcademicAssignment::create([
            'institution_id' => $institution->id,
            'teacher_id' => $teacher->id,
            'course_subject_id' => $courseSubject->id,
            'academic_year_id' => $academicYear->id,
            'section_id' => $section->id,
            'is_active' => true,
        ]);

        // Crear N estudiantes y matrículas
        $enrollments = [];
        for ($i = 1; $i <= $studentsCount; $i++) {
            $u = User::factory()->create(['institution_id' => $institution->id]);
            $st = Student::create([
                'institution_id' => $institution->id,
                'user_id' => $u->id,
                'document' => 'DOC-' . str_pad((string)$i, 4, '0', STR_PAD_LEFT),
                'is_active' => true,
            ]);
            $enr = Enrollment::create([
                'institution_id' => $institution->id,
                'student_id' => $st->id,
                'academic_year_id' => $academicYear->id,
                'section_id' => $section->id,
                'enrollment_date' => '2026-01-15',
                'status' => 'ACTIVE',
                'is_active' => true,
            ]);
            $enrollments[] = $enr;
        }

        return compact('institution', 'gradingSystem', 'academicYear', 'period', 'course', 'section', 'courseSubject', 'assignment', 'enrollments');
    }

    /**
     * Comprueba la fidelidad matemática exacta del promedio ponderado y escalas sin recuperaciones.
     */
    public function test_exact_mathematical_calculation_fidelity()
    {
        $data = $this->createBaseSetup(2);

        // 3 actividades: 40%, 30%, 30%
        $act1 = Activity::create([
            'institution_id' => $data['institution']->id,
            'assignment_id' => $data['assignment']->id,
            'period_id' => $data['period']->id,
            'name' => 'Taller 1',
            'percentage' => 40,
            'is_active' => true,
        ]);
        $act2 = Activity::create([
            'institution_id' => $data['institution']->id,
            'assignment_id' => $data['assignment']->id,
            'period_id' => $data['period']->id,
            'name' => 'Quiz 1',
            'percentage' => 30,
            'is_active' => true,
        ]);
        $act3 = Activity::create([
            'institution_id' => $data['institution']->id,
            'assignment_id' => $data['assignment']->id,
            'period_id' => $data['period']->id,
            'name' => 'Examen Parcial',
            'percentage' => 30,
            'is_active' => true,
        ]);

        $enr1 = $data['enrollments'][0];
        $enr2 = $data['enrollments'][1];

        // Estudiante 1: 4.5 * 0.4 + 3.5 * 0.3 + 4.0 * 0.3 = 1.8 + 1.05 + 1.2 = 4.05 (ALTO, APPROVED)
        Grade::create(['institution_id' => $data['institution']->id, 'enrollment_id' => $enr1->id, 'activity_id' => $act1->id, 'value' => 4.5, 'graded_by' => 1]);
        Grade::create(['institution_id' => $data['institution']->id, 'enrollment_id' => $enr1->id, 'activity_id' => $act2->id, 'value' => 3.5, 'graded_by' => 1]);
        Grade::create(['institution_id' => $data['institution']->id, 'enrollment_id' => $enr1->id, 'activity_id' => $act3->id, 'value' => 4.0, 'graded_by' => 1]);

        // Estudiante 2: 2.0 * 0.4 + 2.5 * 0.3 + 2.0 * 0.3 = 0.8 + 0.75 + 0.6 = 2.15 (BAJO, FAILED)
        Grade::create(['institution_id' => $data['institution']->id, 'enrollment_id' => $enr2->id, 'activity_id' => $act1->id, 'value' => 2.0, 'graded_by' => 1]);
        Grade::create(['institution_id' => $data['institution']->id, 'enrollment_id' => $enr2->id, 'activity_id' => $act2->id, 'value' => 2.5, 'graded_by' => 1]);
        Grade::create(['institution_id' => $data['institution']->id, 'enrollment_id' => $enr2->id, 'activity_id' => $act3->id, 'value' => 2.0, 'graded_by' => 1]);

        $service = app(PeriodResultService::class);
        $service->calculateForAssignment($data['assignment']->id, $data['period']->id);

        $res1 = PeriodResult::where('enrollment_id', $enr1->id)->where('period_id', $data['period']->id)->first();
        $this->assertNotNull($res1);
        $this->assertEquals(4.05, (float) $res1->subject_average);
        $this->assertEquals('APPROVED', $res1->approval_status);
        $this->assertEquals('ALTO', $res1->gradingScale?->name);

        $res2 = PeriodResult::where('enrollment_id', $enr2->id)->where('period_id', $data['period']->id)->first();
        $this->assertNotNull($res2);
        $this->assertEquals(2.15, (float) $res2->subject_average);
        $this->assertEquals('FAILED', $res2->approval_status);
        $this->assertEquals('BAJO', $res2->gradingScale?->name);
    }

    /**
     * Comprueba que la recuperación tiene precedencia si su nota final es superior al promedio.
     */
    public function test_recovery_precedence_in_calculation()
    {
        $data = $this->createBaseSetup(1);
        $enr = $data['enrollments'][0];

        $act = Activity::create([
            'institution_id' => $data['institution']->id,
            'assignment_id' => $data['assignment']->id,
            'period_id' => $data['period']->id,
            'name' => 'Actividad Única',
            'percentage' => 100,
            'is_active' => true,
        ]);

        // Nota original: 2.0 (Reprobado)
        Grade::create(['institution_id' => $data['institution']->id, 'enrollment_id' => $enr->id, 'activity_id' => $act->id, 'value' => 2.0, 'graded_by' => 1]);

        // Recuperación registrada con final_score: 3.5
        Recovery::create([
            'institution_id' => $data['institution']->id,
            'enrollment_id' => $enr->id,
            'assignment_id' => $data['assignment']->id,
            'period_id' => $data['period']->id,
            'teacher_id' => $data['assignment']->teacher_id,
            'previous_score' => 2.0,
            'recovery_score' => 4.0,
            'final_score' => 3.5,
            'status' => 'COMPLETED',
        ]);

        $service = app(PeriodResultService::class);
        $service->calculateForAssignment($data['assignment']->id, $data['period']->id);

        $res = PeriodResult::where('enrollment_id', $enr->id)->first();
        $this->assertNotNull($res);
        // Debe adoptar el 3.5 de la recuperación
        $this->assertEquals(3.5, (float) $res->subject_average);
        $this->assertEquals('APPROVED', $res->approval_status);
        $this->assertEquals('BASICO', $res->gradingScale?->name);
    }

    /**
     * Comprueba la regla de redistribución proporcional cuando las actividades no suman 100%.
     */
    public function test_proportional_weight_redistribution_fidelity()
    {
        $data = $this->createBaseSetup(1);
        $enr = $data['enrollments'][0];

        // Una sola actividad calificada de 50%
        $act = Activity::create([
            'institution_id' => $data['institution']->id,
            'assignment_id' => $data['assignment']->id,
            'period_id' => $data['period']->id,
            'name' => 'Parcial 50%',
            'percentage' => 50,
            'is_active' => true,
        ]);

        Grade::create(['institution_id' => $data['institution']->id, 'enrollment_id' => $enr->id, 'activity_id' => $act->id, 'value' => 4.0, 'graded_by' => 1]);

        $service = app(PeriodResultService::class);
        // skipValidation=true para permitir que sume 50% y probar la redistribución
        $service->calculateForAssignment($data['assignment']->id, $data['period']->id, skipValidation: true);

        $res = PeriodResult::where('enrollment_id', $enr->id)->first();
        $this->assertNotNull($res);
        // (4.0 * 50 / 100) / 50 * 100 = 4.0
        $this->assertEquals(4.0, (float) $res->subject_average);
        $this->assertEquals('ALTO', $res->gradingScale?->name);
    }

    /**
     * Comprueba compatibilidad con rotaciones (solo calcula estudiantes del grupo de rotación).
     */
    public function test_rotation_group_enrollments_compatibility()
    {
        $data = $this->createBaseSetup(4); // 4 estudiantes en la sección

        // Crear grupo de rotación y asignar SOLO a los estudiantes 0 y 1
        $rotGroup = RotationGroup::create([
            'institution_id' => $data['institution']->id,
            'section_id' => $data['section']->id,
            'name' => 'Rotación G1',
            'is_active' => true,
        ]);

        EnrollmentRotationGroup::create([
            'enrollment_id' => $data['enrollments'][0]->id,
            'rotation_group_id' => $rotGroup->id,
            'is_active' => true,
        ]);
        EnrollmentRotationGroup::create([
            'enrollment_id' => $data['enrollments'][1]->id,
            'rotation_group_id' => $rotGroup->id,
            'is_active' => true,
        ]);

        // Asignar la asignación académica al grupo de rotación
        $data['assignment']->update(['rotation_group_id' => $rotGroup->id]);

        $act = Activity::create([
            'institution_id' => $data['institution']->id,
            'assignment_id' => $data['assignment']->id,
            'period_id' => $data['period']->id,
            'name' => 'Actividad Rotación',
            'percentage' => 100,
            'is_active' => true,
        ]);

        // Calificar a los 2 estudiantes de la rotación
        Grade::create(['institution_id' => $data['institution']->id, 'enrollment_id' => $data['enrollments'][0]->id, 'activity_id' => $act->id, 'value' => 4.5, 'graded_by' => 1]);
        Grade::create(['institution_id' => $data['institution']->id, 'enrollment_id' => $data['enrollments'][1]->id, 'activity_id' => $act->id, 'value' => 3.5, 'graded_by' => 1]);

        $service = app(PeriodResultService::class);
        $service->calculateForAssignment($data['assignment']->id, $data['period']->id);

        // Estudiantes 0 y 1 tienen resultado
        $this->assertTrue(PeriodResult::where('enrollment_id', $data['enrollments'][0]->id)->exists());
        $this->assertTrue(PeriodResult::where('enrollment_id', $data['enrollments'][1]->id)->exists());

        // Estudiantes 2 y 3 (fuera de la rotación) NO deben tener resultado
        $this->assertFalse(PeriodResult::where('enrollment_id', $data['enrollments'][2]->id)->exists());
        $this->assertFalse(PeriodResult::where('enrollment_id', $data['enrollments'][3]->id)->exists());
    }

    /**
     * Profiling de consultas SQL: comprueba la reducción drástica de consultas N+1 en un grupo grande.
     */
    public function test_query_reduction_profiling_for_large_group()
    {
        // 30 estudiantes en el grupo
        $data = $this->createBaseSetup(30);

        // 4 actividades que suman 100%
        $activities = [];
        $percentages = [30, 30, 20, 20];
        foreach ($percentages as $idx => $p) {
            $activities[] = Activity::create([
                'institution_id' => $data['institution']->id,
                'assignment_id' => $data['assignment']->id,
                'period_id' => $data['period']->id,
                'name' => "Actividad $idx",
                'percentage' => $p,
                'is_active' => true,
            ]);
        }

        // Calificar a los 30 estudiantes en las 4 actividades (120 notas)
        foreach ($data['enrollments'] as $enr) {
            foreach ($activities as $act) {
                Grade::create([
                    'institution_id' => $data['institution']->id,
                    'enrollment_id' => $enr->id,
                    'activity_id' => $act->id,
                    'value' => 4.0,
                    'graded_by' => 1,
                ]);
            }
        }

        // 2 estudiantes tienen recuperación
        Recovery::create([
            'institution_id' => $data['institution']->id,
            'enrollment_id' => $data['enrollments'][0]->id,
            'assignment_id' => $data['assignment']->id,
            'period_id' => $data['period']->id,
            'teacher_id' => $data['assignment']->teacher_id,
            'previous_score' => 4.0,
            'recovery_score' => 4.8,
            'final_score' => 4.8,
            'status' => 'COMPLETED',
        ]);

        $service = app(PeriodResultService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $service->calculateForAssignment($data['assignment']->id, $data['period']->id);

        $queries = DB::getQueryLog();
        $queryCount = count($queries);

        DB::disableQueryLog();

        // En el código no optimizado, para 30 estudiantes esto superaba 420 consultas SQL.
        // Con la optimización de lectura en bloque, las lecturas se reducen a 4 consultas indexadas.
        // Las escrituras se mantienen con updateOrCreate seguro registro a registro (60 consultas).
        // Total consultas: 74 (reducción de más del 82% frente a >420).
        $this->assertLessThan(80, $queryCount, "El número de consultas ($queryCount) debe ser muy inferior al N+1 previo (>420).");

        // Verificar que los 30 estudiantes quedaron con resultado generado
        $resultsCount = PeriodResult::where('period_id', $data['period']->id)
            ->where('course_subject_id', $data['courseSubject']->id)
            ->count();
        $this->assertEquals(30, $resultsCount);

        // El estudiante con recuperación tiene 4.8
        $resRec = PeriodResult::where('enrollment_id', $data['enrollments'][0]->id)->first();
        $this->assertEquals(4.8, (float) $resRec->subject_average);

        // Los demás estudiantes tienen 4.0
        $resNormal = PeriodResult::where('enrollment_id', $data['enrollments'][1]->id)->first();
        $this->assertEquals(4.0, (float) $resNormal->subject_average);
    }

    /**
     * Comprueba el aislamiento multi-tenant: el cálculo de Tenant A jamás toca a Tenant B.
     */
    public function test_tenant_isolation_in_period_results()
    {
        $tenantA = $this->createBaseSetup(2);
        $tenantB = $this->createBaseSetup(2);

        $actA = Activity::create([
            'institution_id' => $tenantA['institution']->id,
            'assignment_id' => $tenantA['assignment']->id,
            'period_id' => $tenantA['period']->id,
            'name' => 'Actividad A',
            'percentage' => 100,
            'is_active' => true,
        ]);

        $actB = Activity::create([
            'institution_id' => $tenantB['institution']->id,
            'assignment_id' => $tenantB['assignment']->id,
            'period_id' => $tenantB['period']->id,
            'name' => 'Actividad B',
            'percentage' => 100,
            'is_active' => true,
        ]);

        Grade::create(['institution_id' => $tenantA['institution']->id, 'enrollment_id' => $tenantA['enrollments'][0]->id, 'activity_id' => $actA->id, 'value' => 4.5, 'graded_by' => 1]);
        Grade::create(['institution_id' => $tenantA['institution']->id, 'enrollment_id' => $tenantA['enrollments'][1]->id, 'activity_id' => $actA->id, 'value' => 3.5, 'graded_by' => 1]);

        Grade::create(['institution_id' => $tenantB['institution']->id, 'enrollment_id' => $tenantB['enrollments'][0]->id, 'activity_id' => $actB->id, 'value' => 2.5, 'graded_by' => 1]);
        Grade::create(['institution_id' => $tenantB['institution']->id, 'enrollment_id' => $tenantB['enrollments'][1]->id, 'activity_id' => $actB->id, 'value' => 2.0, 'graded_by' => 1]);

        $service = app(PeriodResultService::class);
        $service->calculateForAssignment($tenantA['assignment']->id, $tenantA['period']->id);

        // Resultados solo existen para Tenant A
        $this->assertEquals(2, PeriodResult::where('institution_id', $tenantA['institution']->id)->count());
        $this->assertEquals(0, PeriodResult::where('institution_id', $tenantB['institution']->id)->count());
    }
}
