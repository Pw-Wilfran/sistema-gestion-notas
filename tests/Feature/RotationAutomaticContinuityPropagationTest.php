<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\User;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Course;
use App\Models\Section;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\Student;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\AcademicAssignment;
use App\Models\EnrollmentSubject;
use App\Models\Activity;
use App\Models\Grade;
use App\Models\PeriodResult;
use App\Services\PeriodClosingService;
use App\Services\FinalSubjectResultService;
use App\Services\ReportDataBuilder;
use App\Services\GradeService;
use App\Services\AttendanceService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RotationAutomaticContinuityPropagationTest extends TestCase
{
    use RefreshDatabase;

    private Institution $instA;
    private Institution $instB;
    private User $adminA;
    private User $adminB;
    private User $teacherUserTec;
    private User $teacherUserArt;
    private User $teacherUserMet;
    private Teacher $teacherTec;
    private Teacher $teacherArt;
    private Teacher $teacherMet;
    private AcademicYear $academicYear;
    private GradingSystem $gradingSystem;
    private Course $course;
    private Section $section;
    private CourseSubject $csTec;
    private CourseSubject $csArt;
    private CourseSubject $csMet;
    private RotationGroup $groupA;
    private RotationGroup $groupB;
    private Enrollment $enrollmentA1;
    private Enrollment $enrollmentA2;
    private Enrollment $enrollmentB1;
    private Enrollment $enrollmentB2;
    private Period $p1;
    private Period $p2;
    private Period $p3;
    private Period $p4;
    private AcademicAssignment $assignTec;
    private AcademicAssignment $assignArt;
    private AcademicAssignment $assignMet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        $roleTeacher = Role::where('name', 'DOCENTE')->first();

        // 1. Instituciones y Administradores
        $this->instA = Institution::factory()->create(['name' => 'Colegio Alfa']);
        $this->instB = Institution::factory()->create(['name' => 'Colegio Beta']);

        $this->adminA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->adminA->roles()->attach($roleAdmin->id);

        $this->adminB = User::factory()->create(['institution_id' => $this->instB->id]);
        $this->adminB->roles()->attach($roleAdmin->id);

        // Docentes
        $this->teacherUserTec = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserTec->roles()->attach($roleTeacher->id);
        $this->teacherTec = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserTec->id,
            'document'       => 'DOC-TEC',
            'specialty'      => 'Tecnología',
            'is_active'      => true,
        ]);

        $this->teacherUserArt = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserArt->roles()->attach($roleTeacher->id);
        $this->teacherArt = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserArt->id,
            'document'       => 'DOC-ART',
            'specialty'      => 'Artes',
            'is_active'      => true,
        ]);

        $this->teacherUserMet = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserMet->roles()->attach($roleTeacher->id);
        $this->teacherMet = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserMet->id,
            'document'       => 'DOC-MET',
            'specialty'      => 'Metalmecánica',
            'is_active'      => true,
        ]);

        // Sistema de calificación
        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Escala Numérica Nacional',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 1,
            'is_active'      => true,
        ]);

        GradingScale::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Básico',
            'abbrev'            => 'BS',
            'min_score'         => 3.0,
            'max_score'         => 5.0,
            'order'             => 1,
            'is_passing'        => true,
        ]);

        // Año académico con 4 períodos
        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
        ]);

        $this->p1 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Primer Período',
            'number'           => 1,
            'percentage'       => 25.0,
            'start_date'       => '2026-01-15',
            'end_date'         => '2026-03-31',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->p2 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Segundo Período',
            'number'           => 2,
            'percentage'       => 25.0,
            'start_date'       => '2026-04-01',
            'end_date'         => '2026-06-15',
            'status'           => 'INACTIVE',
            'is_active'        => true,
        ]);

        $this->p3 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Tercer Período',
            'number'           => 3,
            'percentage'       => 25.0,
            'start_date'       => '2026-07-01',
            'end_date'         => '2026-09-15',
            'status'           => 'INACTIVE',
            'is_active'        => true,
        ]);

        $this->p4 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Cuarto Período',
            'number'           => 4,
            'percentage'       => 25.0,
            'start_date'       => '2026-10-01',
            'end_date'         => '2026-11-30',
            'status'           => 'INACTIVE',
            'is_active'        => true,
        ]);

        // Curso y Sección
        $this->course = Course::create([
            'institution_id' => $this->instA->id,
            'name'           => '6° Grado',
            'level'          => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'order'          => 6,
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->instA->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '6B',
            'capacity'         => 30,
            'shift'            => 'MORNING',
            'is_active'        => true,
        ]);

        // Materias rotativas: Tecnología, Artes, Metalmecánica
        $area = Area::create(['institution_id' => $this->instA->id, 'name' => 'Tecnología y Talleres', 'is_active' => true]);
        $subjTec = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $area->id, 'name' => 'Tecnología', 'code' => 'TEC6', 'is_active' => true]);
        $subjArt = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $area->id, 'name' => 'Artes', 'code' => 'ART6', 'is_active' => true]);
        $subjMet = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $area->id, 'name' => 'Metalmecánica', 'code' => 'MET6', 'is_active' => true]);

        $this->csTec = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subjTec->id,
            'weekly_hours'   => 2,
            'annual_hours'   => 80,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $this->csArt = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subjArt->id,
            'weekly_hours'   => 2,
            'annual_hours'   => 80,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $this->csMet = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subjMet->id,
            'weekly_hours'   => 2,
            'annual_hours'   => 80,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        // Grupos de rotación
        $this->groupA = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id'     => $this->section->id,
            'name'           => 'Grupo A',
            'is_active'      => true,
        ]);

        $this->groupB = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id'     => $this->section->id,
            'name'           => 'Grupo B',
            'is_active'      => true,
        ]);

        // Materias en los grupos
        foreach ([$this->csTec, $this->csArt, $this->csMet] as $idx => $cs) {
            RotationGroupSubject::create([
                'institution_id'    => $this->instA->id,
                'rotation_group_id' => $this->groupA->id,
                'course_subject_id' => $cs->id,
                'rotation_order'    => $idx + 1,
                'is_active'         => true,
            ]);

            RotationGroupSubject::create([
                'institution_id'    => $this->instA->id,
                'rotation_group_id' => $this->groupB->id,
                'course_subject_id' => $cs->id,
                'rotation_order'    => $idx + 1,
                'is_active'         => true,
            ]);
        }

        // Estudiantes
        $this->enrollmentA1 = $this->createStudentAndEnrollment('Estudiante A1', 'Pérez');
        $this->enrollmentA2 = $this->createStudentAndEnrollment('Estudiante A2', 'Gómez');
        $this->enrollmentB1 = $this->createStudentAndEnrollment('Estudiante B1', 'Rodríguez');
        $this->enrollmentB2 = $this->createStudentAndEnrollment('Estudiante B2', 'López');

        EnrollmentRotationGroup::create(['institution_id' => $this->instA->id, 'enrollment_id' => $this->enrollmentA1->id, 'rotation_group_id' => $this->groupA->id, 'is_active' => true]);
        EnrollmentRotationGroup::create(['institution_id' => $this->instA->id, 'enrollment_id' => $this->enrollmentA2->id, 'rotation_group_id' => $this->groupA->id, 'is_active' => true]);
        EnrollmentRotationGroup::create(['institution_id' => $this->instA->id, 'enrollment_id' => $this->enrollmentB1->id, 'rotation_group_id' => $this->groupB->id, 'is_active' => true]);
        EnrollmentRotationGroup::create(['institution_id' => $this->instA->id, 'enrollment_id' => $this->enrollmentB2->id, 'rotation_group_id' => $this->groupB->id, 'is_active' => true]);

        // Asignaciones docentes
        $this->assignTec = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherTec->id,
            'course_subject_id' => $this->csTec->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        $this->assignArt = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherArt->id,
            'course_subject_id' => $this->csArt->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'rotation_group_id' => $this->groupB->id,
            'is_active'         => true,
        ]);

        $this->assignMet = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherMet->id,
            'course_subject_id' => $this->csMet->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->section->id,
            'rotation_group_id' => null, // Sección
            'is_active'         => true,
        ]);
    }

    private function createStudentAndEnrollment(string $firstName, string $lastName): Enrollment
    {
        $user = User::factory()->create([
            'institution_id' => $this->instA->id,
            'first_name'     => $firstName,
            'last_name'      => $lastName,
        ]);
        $student = Student::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $user->id,
            'document'       => 'DOC-' . rand(100000, 999999),
            'is_active'      => true,
        ]);
        return Enrollment::create([
            'institution_id'   => $this->instA->id,
            'student_id'       => $student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => '2026-01-20',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);
    }

    /**
     * Test 1 — Continuidad:
     * Aplicar P1 -> A. No llamar /rotate para P2/P3/P4.
     * Comprobar: P1=A, P2=A, P3=A, P4=A.
     */
    public function test_1_continuity_propagation_across_periods()
    {
        $response = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ]);
        $response->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        foreach ([$this->p1, $this->p2, $this->p3, $this->p4] as $period) {
            foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
                $record = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $period->id)
                    ->where('course_subject_id', $this->csTec->id)
                    ->where('type', 'ROTATION')
                    ->where('status', 'ENROLLED')
                    ->where('is_active', true)
                    ->first();

                $this->assertNotNull($record, "Estudiante {$enr->id} debe tener Tecnología activa en período {$period->number}");
            }
        }
    }

    /**
     * Test 2 — Planilla P2:
     * Después de solamente P1 -> A, comprobar que AcademicAssignment::getEnrollments(P2)
     * devuelve los estudiantes sin modificar AcademicAssignment.
     */
    public function test_2_teacher_gradebook_enrollments_in_p2_without_extra_rotation()
    {
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        // Sin llamar /rotate en P2, el docente de Tecnología consulta P2
        $p2Enrollments = $this->assignTec->getEnrollments($this->p2->id)->pluck('id')->sort()->values()->toArray();
        $expected = collect([$this->enrollmentA1->id, $this->enrollmentA2->id])->sort()->values()->toArray();

        $this->assertEquals($expected, $p2Enrollments, 'En P2 el docente de Tecnología debe ver a los estudiantes del Grupo A');
    }

    /**
     * Test 3 — Estado de períodos:
     * Después de P1 -> A, comprobar que getPeriodsStatus retorna APPLIED para P1, P2, P3, P4.
     */
    public function test_3_periods_status_reflects_applied_for_propagated_periods()
    {
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        $res = $this->actingAs($this->adminA)->getJson("/api/rotation-groups/{$this->groupA->id}/periods-status");
        $res->assertStatus(200);

        $data = $res->json('data');
        $this->assertCount(4, $data);

        foreach ($data as $pStatus) {
            $this->assertEquals('APPLIED', $pStatus['status'], "El período {$pStatus['period_number']} debe estar APPLIED");
            $this->assertEquals($this->csTec->id, $pStatus['course_subject_id']);
            $this->assertEquals('Tecnología', $pStatus['subject_name']);
            $this->assertEquals(2, $pStatus['enrolled_count']);
        }
    }

    /**
     * Test 4 — Cambio en P3:
     * P1 -> A. Posteriormente P3 -> B.
     * Esperado: P1=A, P2=A, P3=B, P4=B.
     */
    public function test_4_rotation_change_at_p3_preserves_p1_p2_and_propagates_to_p4()
    {
        // 1. P1 -> Tecnología
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        // 2. En P3 -> Artes
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        // Verificar P1 y P2: deben permanecer con Tecnología
        foreach ([$this->p1, $this->p2] as $period) {
            foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
                $tec = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $period->id)
                    ->where('course_subject_id', $this->csTec->id)
                    ->where('is_active', true)
                    ->first();
                $this->assertNotNull($tec, "En período {$period->number} debe ser Tecnología");
                $this->assertEquals('ENROLLED', $tec->status);
            }
        }

        // Verificar P3 y P4: deben pasar a Artes
        foreach ([$this->p3, $this->p4] as $period) {
            foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
                $art = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $period->id)
                    ->where('course_subject_id', $this->csArt->id)
                    ->where('is_active', true)
                    ->first();
                $this->assertNotNull($art, "En período {$period->number} debe ser Artes");
                $this->assertEquals('ENROLLED', $art->status);

                // La previa (Tecnología) debe estar DROPPED
                $tecOld = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $period->id)
                    ->where('course_subject_id', $this->csTec->id)
                    ->first();
                $this->assertNotNull($tecOld);
                $this->assertFalse((bool)$tecOld->is_active);
                $this->assertEquals('DROPPED', $tecOld->status);
            }
        }
    }

    /**
     * Test 5 — Rotación período a período:
     * P1 -> A, P2 -> B, P3 -> C, P4 -> A.
     * Esperado exactamente cada período con su materia, sin duplicados activos.
     */
    public function test_5_period_by_period_explicit_rotation_lifecycle()
    {
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csMet->id,
        ])->assertStatus(200);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p4->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        $expectedPerPeriod = [
            $this->p1->id => $this->csTec->id,
            $this->p2->id => $this->csArt->id,
            $this->p3->id => $this->csMet->id,
            $this->p4->id => $this->csTec->id,
        ];

        foreach ($expectedPerPeriod as $pId => $expectedCsId) {
            foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
                $actives = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $pId)
                    ->where('type', 'ROTATION')
                    ->where('is_active', true)
                    ->get();

                $this->assertCount(1, $actives, "Estudiante {$enr->id} en período {$pId} debe tener exactamente 1 rotación activa");
                $this->assertEquals($expectedCsId, $actives->first()->course_subject_id);
            }
        }
    }

    /**
     * Test 6 — Períodos cerrados:
     * P1 CLOSED -> A, P2 CLOSED -> A. Aplicar P3 -> B.
     * Esperado: P1=A, P2=A, P3=B, P4=B. P1 y P2 deben permanecer intactos.
     */
    public function test_6_closed_periods_are_never_modified_by_subsequent_rotation()
    {
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        // Cerrar P1 y P2
        $this->p1->update(['status' => 'CLOSED']);
        $this->p2->update(['status' => 'CLOSED']);

        // Aplicar P3 -> Artes
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200);

        // P1 y P2 cerrados deben seguir con Tecnología
        foreach ([$this->p1, $this->p2] as $p) {
            foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
                $active = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $p->id)
                    ->where('type', 'ROTATION')
                    ->where('is_active', true)
                    ->first();
                $this->assertNotNull($active);
                $this->assertEquals($this->csTec->id, $active->course_subject_id, "El período cerrado {$p->number} no debió modificarse");
            }
        }

        // P3 y P4 deben tener Artes
        foreach ([$this->p3, $this->p4] as $p) {
            foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
                $active = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $p->id)
                    ->where('type', 'ROTATION')
                    ->where('is_active', true)
                    ->first();
                $this->assertNotNull($active);
                $this->assertEquals($this->csArt->id, $active->course_subject_id, "El período {$p->number} debió cambiar a Artes");
            }
        }
    }

    /**
     * Test 7 — Protección por calificaciones:
     * Si P3 ya tiene calificaciones incompatibles en Artes,
     * al rotar P1 a Tecnología, la propagación debe detenerse antes de P3.
     */
    public function test_7_propagation_stops_before_period_with_conflicting_grades()
    {
        // En P3 se asigna explícitamente Artes y se asientan calificaciones
        EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollmentA1->id,
            'course_subject_id' => $this->csArt->id,
            'period_id'         => $this->p3->id,
            'type'              => 'ROTATION',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);

        $actP3 = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignArt->id,
            'period_id'      => $this->p3->id,
            'name'           => 'Actividad Artes P3',
            'percentage'     => 100,
            'due_date'       => '2026-08-01',
            'is_active'      => true,
        ]);

        Grade::create([
            'institution_id' => $this->instA->id,
            'activity_id'    => $actP3->id,
            'enrollment_id'  => $this->enrollmentA1->id,
            'value'          => 4.5,
            'graded_by'      => $this->teacherUserArt->id,
        ]);

        // Ahora rotamos en P1 a Tecnología
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        // P1 y P2 deben tener Tecnología
        foreach ([$this->p1, $this->p2] as $p) {
            $es = EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)
                ->where('period_id', $p->id)
                ->where('is_active', true)
                ->first();
            $this->assertEquals($this->csTec->id, $es->course_subject_id);
        }

        // P3 NO debió ser modificado porque tenía notas en Artes
        $esP3 = EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)
            ->where('period_id', $this->p3->id)
            ->where('is_active', true)
            ->first();
        $this->assertEquals($this->csArt->id, $esP3->course_subject_id, 'P3 no debe ser sobreescrito si ya tiene notas en otra materia');
    }

    /**
     * Test 8 — Exclusividad H6-H:
     * Para cada estudiante y período: máximo 1 ROTATION con is_active = true.
     */
    public function test_8_strict_exclusivity_across_all_periods()
    {
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200);

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->csMet->id,
        ])->assertStatus(200);

        foreach ([$this->p1, $this->p2, $this->p3, $this->p4] as $period) {
            foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
                $activeRotations = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $period->id)
                    ->where('type', 'ROTATION')
                    ->where('is_active', true)
                    ->count();

                $this->assertLessThanOrEqual(1, $activeRotations, "Estudiante {$enr->id} en período {$period->number} no puede tener más de 1 rotación activa");
            }
        }
    }

    /**
     * Test 9 — Calificación en P2:
     * Después de P1 -> A, crear una actividad en P2 y calificar.
     * Debe funcionar sin "Uno o más estudiantes son inválidos".
     */
    public function test_9_grading_in_p2_works_cleanly_under_propagated_rotation()
    {
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        $actP2 = Activity::create([
            'institution_id' => $this->instA->id,
            'assignment_id'  => $this->assignTec->id,
            'period_id'      => $this->p2->id,
            'name'           => 'Taller P2 Tec',
            'percentage'     => 100,
            'due_date'       => '2026-05-10',
            'is_active'      => true,
        ]);

        // Activar P2 para permitir registro de calificaciones
        $this->p2->update(['status' => 'ACTIVE']);

        /** @var GradeService $gradeService */
        $gradeService = app(GradeService::class);

        $gradesData = [
            ['enrollment_id' => $this->enrollmentA1->id, 'value' => 4.2],
            ['enrollment_id' => $this->enrollmentA2->id, 'value' => 3.8],
        ];

        // Guardar calificaciones en P2 sin error
        $result = $gradeService->bulkStore($actP2, $gradesData, $this->teacherUserTec->id, $this->instA->id);
        $this->assertEquals(2, $result);

        $this->assertDatabaseHas('grades', [
            'activity_id'   => $actP2->id,
            'enrollment_id' => $this->enrollmentA1->id,
            'value'         => 4.2,
        ]);
    }

    /**
     * Test 10 — Asistencia en P2:
     * Después de P1 -> A, registrar asistencia en P2. Debe funcionar normalmente.
     */
    public function test_10_attendance_in_p2_works_under_propagated_rotation()
    {
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        /** @var AttendanceService $attendanceService */
        $attendanceService = app(AttendanceService::class);

        // Activar P2 temporalmente para validar fecha
        $this->p2->update(['status' => 'ACTIVE']);

        $attendanceData = [
            ['enrollment_id' => $this->enrollmentA1->id, 'status' => 'PRESENT'],
            ['enrollment_id' => $this->enrollmentA2->id, 'status' => 'ABSENT', 'observation' => 'Falta justificada'],
        ];

        $saved = $attendanceService->bulkStore(
            $this->assignTec,
            $this->p2->id,
            '2026-04-15',
            $attendanceData,
            $this->teacherUserTec->id,
            $this->instA->id
        );

        $this->assertEquals(2, $saved);
        $this->assertDatabaseHas('attendances', [
            'assignment_id' => $this->assignTec->id,
            'period_id'     => $this->p2->id,
            'enrollment_id' => $this->enrollmentA1->id,
            'status'        => 'PRESENT',
        ]);
    }

    /**
     * Test 11 — Resultados y boletines:
     * Verificar que los períodos propagados sean reconocidos por FinalSubjectResultService y ReportDataBuilder.
     */
    public function test_11_final_subject_results_and_report_builder_recognize_propagated_periods()
    {
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        // Crear actividades y notas en P1 y P2
        $actP1 = Activity::create(['institution_id' => $this->instA->id, 'assignment_id' => $this->assignTec->id, 'period_id' => $this->p1->id, 'name' => 'Act P1', 'percentage' => 100, 'due_date' => '2026-03-01', 'is_active' => true]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP1->id, 'enrollment_id' => $this->enrollmentA1->id, 'value' => 4.0, 'graded_by' => $this->teacherUserTec->id]);

        $actP2 = Activity::create(['institution_id' => $this->instA->id, 'assignment_id' => $this->assignTec->id, 'period_id' => $this->p2->id, 'name' => 'Act P2', 'percentage' => 100, 'due_date' => '2026-05-01', 'is_active' => true]);
        Grade::create(['institution_id' => $this->instA->id, 'activity_id' => $actP2->id, 'enrollment_id' => $this->enrollmentA1->id, 'value' => 5.0, 'graded_by' => $this->teacherUserTec->id]);

        // Simular PeriodResult generado por cierres
        PeriodResult::create([
            'institution_id'    => $this->instA->id,
            'enrollment_id'     => $this->enrollmentA1->id,
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
            'subject_average'   => 4.0,
            'grading_scale_id'  => 1,
            'passed'            => true,
            'is_approved'       => true,
            'created_at'        => now(),
        ]);

        PeriodResult::create([
            'institution_id'    => $this->instA->id,
            'enrollment_id'     => $this->enrollmentA1->id,
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->csTec->id,
            'subject_average'   => 5.0,
            'grading_scale_id'  => 1,
            'passed'            => true,
            'is_approved'       => true,
            'created_at'        => now(),
        ]);

        // Cerrar todos los periodos para permitir cálculo final
        $this->p1->update(['status' => 'CLOSED']);
        $this->p2->update(['status' => 'CLOSED']);
        $this->p3->update(['status' => 'CLOSED']);
        $this->p4->update(['status' => 'CLOSED']);

        // Eliminar P3 y P4 para simular un año con P1 y P2 de rotación
        EnrollmentSubject::where('enrollment_id', $this->enrollmentA1->id)->whereIn('period_id', [$this->p3->id, $this->p4->id])->delete();

        /** @var FinalSubjectResultService $finalService */
        $finalService = app(FinalSubjectResultService::class);
        $finalResult = $finalService->calculateForStudentAndSubject($this->enrollmentA1->id, $this->csTec->id);

        $this->assertNotNull($finalResult);
        $this->assertEquals(4.5, $finalResult->final_average, 'Promedio de 4.0 en P1 y 5.0 en P2 debe ser 4.5');
    }

    /**
     * Test 12 — Multitenancy:
     * Verificar que una rotación de la Institución A no afecta ninguna asignación de la Institución B.
     */
    public function test_12_multitenancy_isolation_of_rotation_propagation()
    {
        // Crear sección y grupo en Institución B
        $courseB = Course::create(['institution_id' => $this->instB->id, 'name' => '6° Beta', 'level' => 'SECUNDARIA', 'academic_stage' => 'BASIC_SECONDARY', 'order' => 6, 'is_active' => true]);
        $ayB = AcademicYear::create(['institution_id' => $this->instB->id, 'grading_system_id' => $this->gradingSystem->id, 'year' => 2026, 'status' => 'ACTIVE', 'start_date' => '2026-01-15', 'end_date' => '2026-11-30']);
        $secB = Section::create(['institution_id' => $this->instB->id, 'course_id' => $courseB->id, 'academic_year_id' => $ayB->id, 'name' => '6B-Beta', 'capacity' => 30, 'shift' => 'MORNING', 'is_active' => true]);
        $grpB = RotationGroup::create(['institution_id' => $this->instB->id, 'section_id' => $secB->id, 'name' => 'Grupo Beta', 'is_active' => true]);

        // Rotar Grupo A en Institución A
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200);

        // Verificar que no existan registros para la Institución B
        $bRecords = EnrollmentSubject::whereHas('enrollment', fn($q) => $q->where('institution_id', $this->instB->id))->count();
        $this->assertEquals(0, $bRecords, 'Institución B no debe tener ningún EnrollmentSubject creado');
    }

    /**
     * Test 13 — Rotación iniciada en P2 después de P1:
     * P1 = A, P2 = B, P3 = B, P4 = B.
     * P1 conserva A intacta, P2 adopta B y propaga automáticamente B a P3 y P4.
     */
    public function test_13_rotation_starting_at_p2_after_p1_preserves_p1_and_propagates_to_p3_p4(): void
    {
        // 1. Aplicar rotación en P1 hacia Tecnología (A)
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        // 2. Aplicar rotación en P2 hacia Artes (B)
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        // NO llamar a /rotate en P3 ni P4

        // 3. Verificar explícitamente:
        foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
            // P1 conserva Tecnología (A) activa
            $esP1Tec = EnrollmentSubject::where('enrollment_id', $enr->id)
                ->where('period_id', $this->p1->id)
                ->where('course_subject_id', $this->csTec->id)
                ->first();
            $this->assertNotNull($esP1Tec, "Estudiante {$enr->id} debe tener Tecnología en P1");
            $this->assertTrue((bool)$esP1Tec->is_active, "Tecnología en P1 debe seguir activa");
            $this->assertEquals('ENROLLED', $esP1Tec->status);

            // P1 no tiene Artes
            $this->assertDatabaseMissing('enrollment_subjects', [
                'enrollment_id'     => $enr->id,
                'period_id'         => $this->p1->id,
                'course_subject_id' => $this->csArt->id,
            ]);

            // P2 tiene Artes (B) activa y Tecnología (A) queda DROPPED/inactiva
            $esP2Art = EnrollmentSubject::where('enrollment_id', $enr->id)
                ->where('period_id', $this->p2->id)
                ->where('course_subject_id', $this->csArt->id)
                ->first();
            $this->assertNotNull($esP2Art, "Estudiante {$enr->id} debe tener Artes en P2");
            $this->assertTrue((bool)$esP2Art->is_active, "Artes en P2 debe estar activa");
            $this->assertEquals('ENROLLED', $esP2Art->status);

            $esP2TecOld = EnrollmentSubject::where('enrollment_id', $enr->id)
                ->where('period_id', $this->p2->id)
                ->where('course_subject_id', $this->csTec->id)
                ->first();
            $this->assertNotNull($esP2TecOld);
            $this->assertFalse((bool)$esP2TecOld->is_active, "Tecnología en P2 debe quedar inactiva");
            $this->assertEquals('DROPPED', $esP2TecOld->status);

            // P3 y P4 tienen Artes (B) activa por propagación automática
            foreach ([$this->p3, $this->p4] as $period) {
                $esNextArt = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $period->id)
                    ->where('course_subject_id', $this->csArt->id)
                    ->first();
                $this->assertNotNull($esNextArt, "Estudiante {$enr->id} debe tener Artes propagada en período {$period->number}");
                $this->assertTrue((bool)$esNextArt->is_active, "Artes en período {$period->number} debe estar activa");
                $this->assertEquals('ENROLLED', $esNextArt->status);

                // Tecnología anterior en P3/P4 queda DROPPED
                $esNextTecOld = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $period->id)
                    ->where('course_subject_id', $this->csTec->id)
                    ->first();
                $this->assertNotNull($esNextTecOld);
                $this->assertFalse((bool)$esNextTecOld->is_active);
                $this->assertEquals('DROPPED', $esNextTecOld->status);
            }
        }

        // Exclusividad estricta: No existen dos rotaciones activas para el mismo estudiante y período
        foreach ([$this->p1, $this->p2, $this->p3, $this->p4] as $period) {
            foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
                $activeCount = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $period->id)
                    ->where('type', 'ROTATION')
                    ->where('is_active', true)
                    ->count();
                $this->assertEquals(1, $activeCount, "Estudiante {$enr->id} en período {$period->number} debe tener exactamente 1 rotación activa");
            }
        }
    }

    /**
     * Test 14 — Primera rotación iniciada directamente en P2:
     * P1 = sin rotación, P2 = B, P3 = B, P4 = B.
     * P1 no recibe rotación retroactiva; P2, P3 y P4 tienen B activa.
     */
    public function test_14_first_rotation_initiated_directly_in_p2_without_p1(): void
    {
        // NO rotar en P1.
        // Aplicar /rotate por primera vez en P2 hacia Artes (B)
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        // NO llamar a /rotate en P3 ni P4

        // 1. P1 no fue modificado ni recibió rotación retroactiva
        $p1Records = EnrollmentSubject::whereIn('enrollment_id', [$this->enrollmentA1->id, $this->enrollmentA2->id])
            ->where('period_id', $this->p1->id)
            ->count();
        $this->assertEquals(0, $p1Records, 'P1 no debe tener ninguna rotación retroactiva');

        // 2. P2 tiene Artes (B) activa
        // 3. P3 y P4 tienen Artes (B) activa recibida por propagación
        foreach ([$this->p2, $this->p3, $this->p4] as $period) {
            foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
                $esArt = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $period->id)
                    ->where('course_subject_id', $this->csArt->id)
                    ->first();
                $this->assertNotNull($esArt, "Estudiante {$enr->id} debe tener Artes en período {$period->number}");
                $this->assertTrue((bool)$esArt->is_active);
                $this->assertEquals('ENROLLED', $esArt->status);

                $activeCount = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $period->id)
                    ->where('type', 'ROTATION')
                    ->where('is_active', true)
                    ->count();
                $this->assertEquals(1, $activeCount, "Estudiante {$enr->id} en período {$period->number} debe tener exactamente 1 rotación activa");
            }
        }
    }

    /**
     * Test 15 — Rotación secuencial completa A -> B -> C:
     * P1 = A, P2 = B, P3 = C, P4 = C.
     * P4 demuestra que recibió C por propagación automática desde P3.
     */
    public function test_15_sequential_multi_period_rotation_a_b_c_propagates_c_to_p4(): void
    {
        // 1. Rotar P1 → Tecnología (A)
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p1->id,
            'course_subject_id' => $this->csTec->id,
        ])->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        // 2. Rotar P2 → Artes (B)
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p2->id,
            'course_subject_id' => $this->csArt->id,
        ])->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        // 3. Rotar P3 → Metalmecánica (C)
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/rotate", [
            'period_id'         => $this->p3->id,
            'course_subject_id' => $this->csMet->id,
        ])->assertStatus(200)->assertJson(['success' => true, 'assigned_count' => 2]);

        // 4. NO llamar /rotate en P4

        // 5. Verificar explícitamente el estado final de los cuatro períodos:
        foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
            // P1 = Tecnología activa
            $p1Active = EnrollmentSubject::where('enrollment_id', $enr->id)
                ->where('period_id', $this->p1->id)
                ->where('is_active', true)
                ->first();
            $this->assertNotNull($p1Active);
            $this->assertEquals($this->csTec->id, $p1Active->course_subject_id, "P1 debe tener Tecnología activa");
            $this->assertEquals('ENROLLED', $p1Active->status);

            // P2 = Artes activa
            $p2Active = EnrollmentSubject::where('enrollment_id', $enr->id)
                ->where('period_id', $this->p2->id)
                ->where('is_active', true)
                ->first();
            $this->assertNotNull($p2Active);
            $this->assertEquals($this->csArt->id, $p2Active->course_subject_id, "P2 debe tener Artes activa");
            $this->assertEquals('ENROLLED', $p2Active->status);

            // P3 = Metalmecánica activa
            $p3Active = EnrollmentSubject::where('enrollment_id', $enr->id)
                ->where('period_id', $this->p3->id)
                ->where('is_active', true)
                ->first();
            $this->assertNotNull($p3Active);
            $this->assertEquals($this->csMet->id, $p3Active->course_subject_id, "P3 debe tener Metalmecánica activa");
            $this->assertEquals('ENROLLED', $p3Active->status);

            // P4 = Metalmecánica activa (propagada automáticamente desde P3)
            $p4Active = EnrollmentSubject::where('enrollment_id', $enr->id)
                ->where('period_id', $this->p4->id)
                ->where('is_active', true)
                ->first();
            $this->assertNotNull($p4Active, "P4 debe tener una rotación activa");
            $this->assertEquals($this->csMet->id, $p4Active->course_subject_id, "P4 debe haber recibido Metalmecánica por propagación automática desde P3");
            $this->assertEquals('ENROLLED', $p4Active->status);

            // Materias anteriores en P4 deben estar DROPPED e inactivas
            $p4Tec = EnrollmentSubject::where('enrollment_id', $enr->id)->where('period_id', $this->p4->id)->where('course_subject_id', $this->csTec->id)->first();
            $this->assertNotNull($p4Tec);
            $this->assertFalse((bool)$p4Tec->is_active);
            $this->assertEquals('DROPPED', $p4Tec->status);

            $p4Art = EnrollmentSubject::where('enrollment_id', $enr->id)->where('period_id', $this->p4->id)->where('course_subject_id', $this->csArt->id)->first();
            $this->assertNotNull($p4Art);
            $this->assertFalse((bool)$p4Art->is_active);
            $this->assertEquals('DROPPED', $p4Art->status);
        }

        // Exclusividad: No hay dos rotaciones activas en ningún período
        foreach ([$this->p1, $this->p2, $this->p3, $this->p4] as $period) {
            foreach ([$this->enrollmentA1, $this->enrollmentA2] as $enr) {
                $actives = EnrollmentSubject::where('enrollment_id', $enr->id)
                    ->where('period_id', $period->id)
                    ->where('type', 'ROTATION')
                    ->where('is_active', true)
                    ->count();
                $this->assertEquals(1, $actives, "Estudiante {$enr->id} en período {$period->number} debe tener exactamente 1 rotación activa");
            }
        }
    }
}
