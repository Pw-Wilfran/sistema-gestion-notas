<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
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
use App\Models\Teacher;
use App\Models\User;
use App\Services\FinalSubjectResultService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinalSubjectResultOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function createAcademicBase(string $instName = 'Colegio Paso 4'): array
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

        $periods = collect([
            Period::create([
                'institution_id' => $institution->id,
                'academic_year_id' => $academicYear->id,
                'name' => 'Periodo 1',
                'number' => 1,
                'percentage' => 25,
                'start_date' => '2026-01-01',
                'end_date' => '2026-03-31',
                'status' => 'CLOSED',
                'is_active' => true,
            ]),
            Period::create([
                'institution_id' => $institution->id,
                'academic_year_id' => $academicYear->id,
                'name' => 'Periodo 2',
                'number' => 2,
                'percentage' => 25,
                'start_date' => '2026-04-01',
                'end_date' => '2026-06-30',
                'status' => 'CLOSED',
                'is_active' => true,
            ]),
            Period::create([
                'institution_id' => $institution->id,
                'academic_year_id' => $academicYear->id,
                'name' => 'Periodo 3',
                'number' => 3,
                'percentage' => 25,
                'start_date' => '2026-07-01',
                'end_date' => '2026-09-30',
                'status' => 'CLOSED',
                'is_active' => true,
            ]),
            Period::create([
                'institution_id' => $institution->id,
                'academic_year_id' => $academicYear->id,
                'name' => 'Periodo 4',
                'number' => 4,
                'percentage' => 25,
                'start_date' => '2026-10-01',
                'end_date' => '2026-12-31',
                'status' => 'CLOSED',
                'is_active' => true,
            ]),
        ]);

        $course = Course::create([
            'institution_id' => $institution->id,
            'name' => 'Grado 11',
            'level' => 'MEDIA',
            'academic_stage' => 'ACADEMIC',
            'is_active' => true,
        ]);

        $section = Section::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'academic_year_id' => $academicYear->id,
            'name' => '11-A',
            'is_active' => true,
        ]);

        $area = Area::create(['institution_id' => $institution->id, 'name' => 'Ciencias Básicas', 'is_active' => true]);
        $subject1 = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Matemáticas', 'code' => 'MAT11', 'is_active' => true]);
        $subject2 = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Física', 'code' => 'FIS11', 'is_active' => true]);

        $cs1 = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'subject_id' => $subject1->id,
            'hours_per_week' => 4,
            'weight' => 100,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        $cs2 = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'subject_id' => $subject2->id,
            'hours_per_week' => 3,
            'weight' => 100,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        return compact(
            'institution',
            'gradingSystem',
            'scaleBajo',
            'scaleBasico',
            'scaleAlto',
            'scaleSuperior',
            'academicYear',
            'periods',
            'course',
            'section',
            'cs1',
            'cs2'
        );
    }

    private function createStudent(array $base, string $doc = '1001'): Enrollment
    {
        $user = User::factory()->create([
            'institution_id' => $base['institution']->id,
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

    public function test_exact_mathematical_fidelity_and_scale_assignment(): void
    {
        $base = $this->createAcademicBase();
        $enrollment = $this->createStudent($base, '1001');

        // Notas: P1: 3.5, P2: 4.0, P3: 4.5, P4: 4.0 -> Ponderado 4.00 (25% cada uno)
        $scores = [3.5, 4.0, 4.5, 4.0];
        foreach ($base['periods'] as $idx => $p) {
            PeriodResult::create([
                'institution_id' => $base['institution']->id,
                'enrollment_id' => $enrollment->id,
                'period_id' => $p->id,
                'course_subject_id' => $base['cs1']->id,
                'grading_scale_id' => $base['scaleAlto']->id,
                'subject_average' => $scores[$idx],
                'approval_status' => 'APPROVED',
            ]);
        }

        /** @var FinalSubjectResultService $service */
        $service = app(FinalSubjectResultService::class);
        $result = $service->calculateForStudentAndSubject($enrollment->id, $base['cs1']->id);

        $this->assertNotNull($result);
        $this->assertEquals(4.00, $result->final_average);
        $this->assertEquals('APPROVED', $result->approval_status);
        $this->assertFalse($result->is_failed);
        $this->assertEquals(0, $result->periods_failed);
        $this->assertEquals($base['scaleAlto']->id, $result->grading_scale_id);
        $this->assertEquals($base['institution']->id, $result->institution_id);
    }

    public function test_passing_score_and_failed_periods_accounting(): void
    {
        $base = $this->createAcademicBase();
        $enrollment = $this->createStudent($base, '1002');

        // Notas: P1: 2.0 (F), P2: 2.5 (F), P3: 3.0 (A), P4: 2.5 (F) -> Ponderado 2.50
        $scores = [2.0, 2.5, 3.0, 2.5];
        $statuses = ['FAILED', 'FAILED', 'APPROVED', 'FAILED'];

        foreach ($base['periods'] as $idx => $p) {
            PeriodResult::create([
                'institution_id' => $base['institution']->id,
                'enrollment_id' => $enrollment->id,
                'period_id' => $p->id,
                'course_subject_id' => $base['cs1']->id,
                'grading_scale_id' => $statuses[$idx] === 'FAILED' ? $base['scaleBajo']->id : $base['scaleBasico']->id,
                'subject_average' => $scores[$idx],
                'approval_status' => $statuses[$idx],
            ]);
        }

        /** @var FinalSubjectResultService $service */
        $service = app(FinalSubjectResultService::class);
        $result = $service->calculateForStudentAndSubject($enrollment->id, $base['cs1']->id);

        $this->assertNotNull($result);
        $this->assertEquals(2.50, $result->final_average);
        $this->assertEquals('FAILED', $result->approval_status);
        $this->assertTrue($result->is_failed);
        $this->assertEquals(3, $result->periods_failed);
        $this->assertEquals($base['scaleBajo']->id, $result->grading_scale_id);
    }

    public function test_ranking_positions_and_ties_in_section(): void
    {
        $base = $this->createAcademicBase();

        $e1 = $this->createStudent($base, '101');
        $e2 = $this->createStudent($base, '102');
        $e3 = $this->createStudent($base, '103');
        $e4 = $this->createStudent($base, '104');

        // Configurar notas para Cs1:
        // E1: 4.80, E2: 4.80 (Empate en puesto 1), E3: 4.00 (Puesto 3), E4: 3.00 (Puesto 4)
        $studentAverages = [
            $e1->id => [4.8, 4.8, 4.8, 4.8], // 4.80
            $e2->id => [4.8, 4.8, 4.8, 4.8], // 4.80 (Empate)
            $e3->id => [4.0, 4.0, 4.0, 4.0], // 4.00
            $e4->id => [3.0, 3.0, 3.0, 3.0], // 3.00
        ];

        foreach ($studentAverages as $enrollmentId => $scores) {
            foreach ($base['periods'] as $idx => $p) {
                PeriodResult::create([
                    'institution_id' => $base['institution']->id,
                    'enrollment_id' => $enrollmentId,
                    'period_id' => $p->id,
                    'course_subject_id' => $base['cs1']->id,
                    'grading_scale_id' => $base['scaleAlto']->id,
                    'subject_average' => $scores[$idx],
                    'approval_status' => 'APPROVED',
                ]);
            }
        }

        /** @var FinalSubjectResultService $service */
        $service = app(FinalSubjectResultService::class);
        $service->calculateForSection($base['section']->id);

        $r1 = FinalSubjectResult::where('enrollment_id', $e1->id)->where('course_subject_id', $base['cs1']->id)->first();
        $r2 = FinalSubjectResult::where('enrollment_id', $e2->id)->where('course_subject_id', $base['cs1']->id)->first();
        $r3 = FinalSubjectResult::where('enrollment_id', $e3->id)->where('course_subject_id', $base['cs1']->id)->first();
        $r4 = FinalSubjectResult::where('enrollment_id', $e4->id)->where('course_subject_id', $base['cs1']->id)->first();

        $this->assertEquals(1, $r1->ranking_position, 'Estudiante 1 debe tener puesto 1');
        $this->assertEquals(1, $r2->ranking_position, 'Estudiante 2 (empate) debe tener puesto 1');
        $this->assertEquals(3, $r3->ranking_position, 'Estudiante 3 debe tener puesto 3 (salto por empate)');
        $this->assertEquals(4, $r4->ranking_position, 'Estudiante 4 debe tener puesto 4');
    }

    public function test_rotation_cross_lifecycle_preserves_independent_results_without_uncursed_periods(): void
    {
        $institution = Institution::create(['name' => 'Colegio Rotaciones', 'is_active' => true]);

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

        GradingScale::create([
            'institution_id' => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name' => 'BASICO',
            'min_score' => 3.0,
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
            'name' => 'Grado 9',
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

        $area = Area::create(['institution_id' => $institution->id, 'name' => 'Tecnología y Artes', 'is_active' => true]);
        $subTec = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Tecnología', 'code' => 'TEC9', 'is_active' => true]);
        $subArt = Subject::create(['institution_id' => $institution->id, 'area_id' => $area->id, 'name' => 'Artes', 'code' => 'ART9', 'is_active' => true]);

        $csTec = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'subject_id' => $subTec->id,
            'hours_per_week' => 2,
            'weight' => 100,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        $csArt = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'subject_id' => $subArt->id,
            'hours_per_week' => 2,
            'weight' => 100,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        // Dos grupos de rotación
        $groupA = RotationGroup::create(['institution_id' => $institution->id, 'section_id' => $section->id, 'name' => 'Grupo Alfa', 'is_active' => true]);
        $groupB = RotationGroup::create(['institution_id' => $institution->id, 'section_id' => $section->id, 'name' => 'Grupo Beta', 'is_active' => true]);

        RotationGroupSubject::create(['institution_id' => $institution->id, 'rotation_group_id' => $groupA->id, 'course_subject_id' => $csTec->id, 'is_active' => true]);
        RotationGroupSubject::create(['institution_id' => $institution->id, 'rotation_group_id' => $groupB->id, 'course_subject_id' => $csArt->id, 'is_active' => true]);

        // Estudiantes
        $uA = User::factory()->create(['institution_id' => $institution->id, 'first_name' => 'Alumno', 'last_name' => 'Alfa']);
        $stA = Student::create(['institution_id' => $institution->id, 'user_id' => $uA->id, 'document' => 'DOC_A', 'is_active' => true]);
        $enrA = Enrollment::create(['institution_id' => $institution->id, 'student_id' => $stA->id, 'academic_year_id' => $academicYear->id, 'section_id' => $section->id, 'enrollment_date' => '2026-01-15', 'status' => 'ACTIVE', 'is_active' => true]);

        $uB = User::factory()->create(['institution_id' => $institution->id, 'first_name' => 'Alumno', 'last_name' => 'Beta']);
        $stB = Student::create(['institution_id' => $institution->id, 'user_id' => $uB->id, 'document' => 'DOC_B', 'is_active' => true]);
        $enrB = Enrollment::create(['institution_id' => $institution->id, 'student_id' => $stB->id, 'academic_year_id' => $academicYear->id, 'section_id' => $section->id, 'enrollment_date' => '2026-01-15', 'status' => 'ACTIVE', 'is_active' => true]);

        // Estudiante A pertenece a Grupo Alfa en P1 (Tecnología) y pasa a Artes en P2
        EnrollmentRotationGroup::create(['institution_id' => $institution->id, 'enrollment_id' => $enrA->id, 'rotation_group_id' => $groupA->id, 'is_active' => true]);
        EnrollmentSubject::create(['enrollment_id' => $enrA->id, 'course_subject_id' => $csTec->id, 'period_id' => $p1->id, 'type' => 'ROTATION', 'is_active' => true]);
        EnrollmentSubject::create(['enrollment_id' => $enrA->id, 'course_subject_id' => $csArt->id, 'period_id' => $p2->id, 'type' => 'ROTATION', 'is_active' => true]);

        // Estudiante B pertenece a Grupo Beta en P1 (Artes) y pasa a Tecnología en P2
        EnrollmentRotationGroup::create(['institution_id' => $institution->id, 'enrollment_id' => $enrB->id, 'rotation_group_id' => $groupB->id, 'is_active' => true]);
        EnrollmentSubject::create(['enrollment_id' => $enrB->id, 'course_subject_id' => $csArt->id, 'period_id' => $p1->id, 'type' => 'ROTATION', 'is_active' => true]);
        EnrollmentSubject::create(['enrollment_id' => $enrB->id, 'course_subject_id' => $csTec->id, 'period_id' => $p2->id, 'type' => 'ROTATION', 'is_active' => true]);

        // PeriodResults:
        // Estudiante A: P1 Tecnología = 4.5; P2 Artes = 3.8
        PeriodResult::create(['institution_id' => $institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $p1->id, 'course_subject_id' => $csTec->id, 'subject_average' => 4.5, 'approval_status' => 'APPROVED']);
        PeriodResult::create(['institution_id' => $institution->id, 'enrollment_id' => $enrA->id, 'period_id' => $p2->id, 'course_subject_id' => $csArt->id, 'subject_average' => 3.8, 'approval_status' => 'APPROVED']);

        // Estudiante B: P1 Artes = 4.2; P2 Tecnología = 3.5
        PeriodResult::create(['institution_id' => $institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $p1->id, 'course_subject_id' => $csArt->id, 'subject_average' => 4.2, 'approval_status' => 'APPROVED']);
        PeriodResult::create(['institution_id' => $institution->id, 'enrollment_id' => $enrB->id, 'period_id' => $p2->id, 'course_subject_id' => $csTec->id, 'subject_average' => 3.5, 'approval_status' => 'APPROVED']);

        /** @var FinalSubjectResultService $service */
        $service = app(FinalSubjectResultService::class);
        $service->calculateForSection($section->id);

        // Validaciones para Estudiante A:
        $finalATec = FinalSubjectResult::where('enrollment_id', $enrA->id)->where('course_subject_id', $csTec->id)->first();
        $finalAArt = FinalSubjectResult::where('enrollment_id', $enrA->id)->where('course_subject_id', $csArt->id)->first();

        $this->assertNotNull($finalATec, 'Estudiante A debe conservar resultado final en Tecnología');
        $this->assertEquals(4.50, $finalATec->final_average);
        $this->assertNotNull($finalAArt, 'Estudiante A debe conservar resultado final en Artes');
        $this->assertEquals(3.80, $finalAArt->final_average);

        // Validaciones para Estudiante B:
        $finalBArt = FinalSubjectResult::where('enrollment_id', $enrB->id)->where('course_subject_id', $csArt->id)->first();
        $finalBTec = FinalSubjectResult::where('enrollment_id', $enrB->id)->where('course_subject_id', $csTec->id)->first();

        $this->assertNotNull($finalBArt, 'Estudiante B debe conservar resultado final en Artes');
        $this->assertEquals(4.20, $finalBArt->final_average);
        $this->assertNotNull($finalBTec, 'Estudiante B debe conservar resultado final en Tecnología');
        $this->assertEquals(3.50, $finalBTec->final_average);
    }

    public function test_multi_tenant_isolation_in_final_subject_results(): void
    {
        $baseA = $this->createAcademicBase('Institución Alfa');
        $baseB = $this->createAcademicBase('Institución Beta');

        $enrA = $this->createStudent($baseA, 'Alfa1');
        $enrB = $this->createStudent($baseB, 'Beta1');

        foreach ($baseA['periods'] as $p) {
            PeriodResult::create([
                'institution_id' => $baseA['institution']->id,
                'enrollment_id' => $enrA->id,
                'period_id' => $p->id,
                'course_subject_id' => $baseA['cs1']->id,
                'subject_average' => 4.0,
                'approval_status' => 'APPROVED',
            ]);
        }

        foreach ($baseB['periods'] as $p) {
            PeriodResult::create([
                'institution_id' => $baseB['institution']->id,
                'enrollment_id' => $enrB->id,
                'period_id' => $p->id,
                'course_subject_id' => $baseB['cs1']->id,
                'subject_average' => 3.0,
                'approval_status' => 'APPROVED',
            ]);
        }

        /** @var FinalSubjectResultService $service */
        $service = app(FinalSubjectResultService::class);
        $service->calculateForSection($baseA['section']->id);

        $resultsA = FinalSubjectResult::where('institution_id', $baseA['institution']->id)->get();
        $resultsB = FinalSubjectResult::where('institution_id', $baseB['institution']->id)->get();

        $this->assertNotEmpty($resultsA);
        $this->assertEmpty($resultsB, 'Calcular sección en Tenant A no debe generar registros en Tenant B');
    }

    public function test_query_reduction_and_deferred_ranking_profiling(): void
    {
        $base = $this->createAcademicBase();

        // Crear 10 estudiantes
        $enrollments = collect();
        for ($i = 1; $i <= 10; $i++) {
            $enrollments->push($this->createStudent($base, "200$i"));
        }

        // Crear resultados de período para 2 materias (Cs1 y Cs2) en los 4 períodos
        foreach ($enrollments as $enr) {
            foreach ([$base['cs1'], $base['cs2']] as $cs) {
                foreach ($base['periods'] as $p) {
                    PeriodResult::create([
                        'institution_id' => $base['institution']->id,
                        'enrollment_id' => $enr->id,
                        'period_id' => $p->id,
                        'course_subject_id' => $cs->id,
                        'subject_average' => rand(300, 500) / 100,
                        'approval_status' => 'APPROVED',
                    ]);
                }
            }
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        /** @var FinalSubjectResultService $service */
        $service = app(FinalSubjectResultService::class);
        $service->calculateForSection($base['section']->id);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $totalQueries = count($queries);

        // Verificar que todos los resultados tengan ranking asignado
        $allResults = FinalSubjectResult::whereIn('enrollment_id', $enrollments->pluck('id'))->get();
        $this->assertCount(20, $allResults, 'Deben existir 20 resultados (10 estudiantes x 2 materias)');

        foreach ($allResults as $r) {
            $this->assertNotNull($r->ranking_position, "El resultado ID {$r->id} debe tener ranking_position");
            $this->assertGreaterThanOrEqual(1, $r->ranking_position);
            $this->assertLessThanOrEqual(10, $r->ranking_position);
        }

        // Con 10 estudiantes y 2 materias:
        // Antes: el ranking se recalculaba 20 veces (10 estudiantes x 2 materias), produciendo >700 consultas.
        // Ahora: se difiere el ranking a 1 vez por materia, manteniéndose por debajo de 500 consultas.
        $this->assertLessThan(500, $totalQueries, "El número de consultas ($totalQueries) debe ser significativamente menor a la versión no optimizada (~700 consultas).");

        // Verificación de que no se ejecutan UPDATE redundantes si la posición no cambia:
        DB::flushQueryLog();
        DB::enableQueryLog();

        $service->calculateForSection($base['section']->id);

        $rerunQueries = DB::getQueryLog();
        DB::disableQueryLog();

        // En la segunda corrida, no debe haber ningún UPDATE en final_subject_results para ranking_position
        $rankingUpdates = collect($rerunQueries)->filter(function ($q) {
            return str_contains(strtolower($q['query']), 'update') && str_contains(strtolower($q['query']), 'final_subject_results') && str_contains(strtolower($q['query']), 'ranking_position');
        });

        $this->assertCount(0, $rankingUpdates, 'No deben ejecutarse sentencias UPDATE para ranking_position si la posición no ha cambiado');
    }
}
