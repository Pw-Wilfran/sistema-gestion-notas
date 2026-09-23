<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\User;
use App\Models\Student;
use App\Models\Course;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\Section;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Enrollment;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\PeriodResult;
use App\Models\Activity;
use App\Models\Grade;
use App\Models\Teacher;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
use App\Models\AcademicAssignment;
use App\Services\Academic\RotationService;
use App\Services\PeriodResultService;
use App\Services\StudentSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

class HRot03ReRotationLifecycleReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected AcademicYear $academicYear;
    protected Period $period1;
    protected Course $course;
    protected Section $section;
    protected Teacher $teacher;
    protected User $teacherUser;
    protected GradingSystem $gradingSystem;
    protected Area $area;
    protected CourseSubject $csA;
    protected CourseSubject $csB;
    protected CourseSubject $csRegular;
    protected RotationGroup $rotationGroup;
    protected AcademicAssignment $assignmentA;
    protected AcademicAssignment $assignmentB;
    protected AcademicAssignment $assignmentRegular;
    protected Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'Institución H-ROT-03',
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

        GradingScale::create([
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

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sexto',
            'level'          => 6,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '6A',
            'shift'            => 'MORNING',
            'is_active'        => true,
        ]);

        $this->area = Area::create(['institution_id' => $this->institution->id, 'name' => 'Técnica', 'is_active' => true]);

        $this->teacherUser = User::factory()->create(['institution_id' => $this->institution->id, 'is_active' => true]);
        $this->teacher = Teacher::create(['institution_id' => $this->institution->id, 'user_id' => $this->teacherUser->id, 'document' => '12345678', 'is_active' => true]);

        // Materia Regular (ej: Biología)
        $subjReg = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Biología', 'code' => 'BIO6', 'is_active' => true]);
        $this->csRegular = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjReg->id, 'is_required' => true, 'is_active' => true]);
        $this->assignmentRegular = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $this->csRegular->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'is_active'        => true,
        ]);

        // Materia Rotativa A (ej: Ebanistería)
        $subjA = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Ebanistería', 'code' => 'EBA6', 'is_active' => true]);
        $this->csA = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjA->id, 'is_required' => true, 'is_active' => true]);

        // Materia Rotativa B (ej: Metalmecánica)
        $subjB = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Metalmecánica', 'code' => 'MET6', 'is_active' => true]);
        $this->csB = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjB->id, 'is_required' => true, 'is_active' => true]);

        // Grupo de Rotación G1
        $this->rotationGroup = RotationGroup::create([
            'institution_id' => $this->institution->id,
            'section_id'     => $this->section->id,
            'name'           => 'Grupo G1',
            'is_active'      => true,
        ]);

        // Configurar ambas materias en el grupo de rotación
        RotationGroupSubject::create(['rotation_group_id' => $this->rotationGroup->id, 'course_subject_id' => $this->csA->id, 'rotation_order' => 1, 'is_active' => true]);
        RotationGroupSubject::create(['rotation_group_id' => $this->rotationGroup->id, 'course_subject_id' => $this->csB->id, 'rotation_order' => 2, 'is_active' => true]);

        // Asignaciones docentes para ambas materias rotativas vinculadas al grupo
        $this->assignmentA = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $this->csA->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'rotation_group_id'=> $this->rotationGroup->id,
            'is_active'        => true,
        ]);

        $this->assignmentB = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $this->csB->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'rotation_group_id'=> $this->rotationGroup->id,
            'is_active'        => true,
        ]);

        // Estudiante activo asignado al grupo de rotación
        $u = User::factory()->create(['institution_id' => $this->institution->id, 'first_name' => 'Antonia Test']);
        $st = Student::create(['institution_id' => $this->institution->id, 'user_id' => $u->id, 'document' => '99887766']);
        $this->enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $st->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        EnrollmentRotationGroup::create([
            'rotation_group_id' => $this->rotationGroup->id,
            'enrollment_id'     => $this->enrollment->id,
            'is_active'         => true,
        ]);
    }

    /**
     * 1. test_re_rotation_is_blocked_when_grades_exist
     * Materia A activa.
     * Existe Grade.
     * Intentar rotar a B -> lanza ValidationException.
     * Materia A sigue ENROLLED e is_active = true.
     * Materia B no queda activa ni ENROLLED.
     * Grade sigue intacto en la base de datos.
     */
    public function test_re_rotation_is_blocked_when_grades_exist(): void
    {
        $rotationService = app(RotationService::class);

        // 1. Aplicar rotación inicial a Materia A en Periodo 1
        $rotationService->applyRotation($this->rotationGroup->id, $this->period1->id, $this->csA->id);

        $esA = EnrollmentSubject::where('enrollment_id', $this->enrollment->id)
            ->where('course_subject_id', $this->csA->id)
            ->where('period_id', $this->period1->id)
            ->first();

        $this->assertNotNull($esA);
        $this->assertEquals('ENROLLED', $esA->status);
        $this->assertTrue((bool)$esA->is_active);

        // 2. Crear actividad en Materia A y registrar nota Grade para el estudiante
        $activityA = Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $this->assignmentA->id,
            'period_id'      => $this->period1->id,
            'name'           => 'Taller Ebanistería 1',
            'percentage'     => 50,
            'is_active'      => true,
        ]);

        $gradeA = Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $this->enrollment->id,
            'activity_id'    => $activityA->id,
            'value'          => 4.5,
            'graded_by'      => $this->teacherUser->id,
        ]);

        // 3. Intentar re-rotar a Materia B -> Debe bloquearse con ValidationException
        $thrown = false;
        try {
            $rotationService->applyRotation($this->rotationGroup->id, $this->period1->id, $this->csB->id);
        } catch (ValidationException $e) {
            $thrown = true;
            $this->assertArrayHasKey('course_subject_id', $e->errors());
            $this->assertStringContainsString('ya existen calificaciones registradas', $e->errors()['course_subject_id'][0]);
        }

        $this->assertTrue($thrown, 'applyRotation debió ser bloqueada por calificaciones existentes');

        // 4. Materia A sigue ENROLLED e is_active = true
        $esAFresh = EnrollmentSubject::find($esA->id);
        $this->assertEquals('ENROLLED', $esAFresh->status);
        $this->assertTrue((bool)$esAFresh->is_active);

        // 5. Materia B NO queda activa ni creada/enrolled
        $this->assertDatabaseMissing('enrollment_subjects', [
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csB->id,
            'period_id'         => $this->period1->id,
            'is_active'         => true,
        ]);

        // 6. Grade sigue intacto
        $this->assertDatabaseHas('grades', [
            'id'    => $gradeA->id,
            'value' => 4.5,
        ]);
    }

    /**
     * 2. test_re_rotation_is_blocked_when_period_result_exists
     * Materia A activa.
     * Existe PeriodResult.
     * Intentar rotar a B -> debe bloquearse con ValidationException.
     * Materia A sigue activa y ENROLLED.
     * Materia B no queda activa.
     * PeriodResult sigue intacto.
     */
    public function test_re_rotation_is_blocked_when_period_result_exists(): void
    {
        $rotationService = app(RotationService::class);
        $periodResultService = app(PeriodResultService::class);

        // 1. Aplicar rotación inicial a Materia A
        $rotationService->applyRotation($this->rotationGroup->id, $this->period1->id, $this->csA->id);

        $esA = EnrollmentSubject::where('enrollment_id', $this->enrollment->id)
            ->where('course_subject_id', $this->csA->id)
            ->where('period_id', $this->period1->id)
            ->first();

        // 2. Crear actividad al 100%, calificar y generar PeriodResult consolidado
        $activityA = Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $this->assignmentA->id,
            'period_id'      => $this->period1->id,
            'name'           => 'Evaluación Completa Ebanistería',
            'percentage'     => 100,
            'is_active'      => true,
        ]);

        Grade::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $this->enrollment->id,
            'activity_id'    => $activityA->id,
            'value'          => 4.0,
            'graded_by'      => $this->teacherUser->id,
        ]);

        $periodResultService->calculateForAssignment($this->assignmentA->id, $this->period1->id, skipValidation: true);

        $prA = PeriodResult::where('enrollment_id', $this->enrollment->id)
            ->where('course_subject_id', $this->csA->id)
            ->where('period_id', $this->period1->id)
            ->first();
        $this->assertNotNull($prA);

        // 3. Intentar re-rotar a Materia B -> Debe bloquearse con ValidationException
        $thrown = false;
        try {
            $rotationService->applyRotation($this->rotationGroup->id, $this->period1->id, $this->csB->id);
        } catch (ValidationException $e) {
            $thrown = true;
            $this->assertArrayHasKey('course_subject_id', $e->errors());
            $this->assertStringContainsString('ya existen calificaciones registradas', $e->errors()['course_subject_id'][0]);
        }

        $this->assertTrue($thrown, 'applyRotation debió ser bloqueada por PeriodResult existente');

        // 4. Materia A sigue activa y ENROLLED
        $esAFresh = EnrollmentSubject::find($esA->id);
        $this->assertEquals('ENROLLED', $esAFresh->status);
        $this->assertTrue((bool)$esAFresh->is_active);

        // 5. Materia B NO queda activa
        $this->assertDatabaseMissing('enrollment_subjects', [
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csB->id,
            'period_id'         => $this->period1->id,
            'is_active'         => true,
        ]);

        // 6. PeriodResult sigue intacto
        $this->assertDatabaseHas('period_results', [
            'id'              => $prA->id,
            'subject_average' => 4.0,
        ]);
    }

    /**
     * 3. test_re_rotation_is_allowed_without_grades_or_period_results
     * Materia A activa.
     * No existen Grade ni PeriodResult.
     * Rotar a B.
     * Materia A queda DROPPED e inactiva.
     * Materia B queda ENROLLED y activa.
     */
    public function test_re_rotation_is_allowed_without_grades_or_period_results(): void
    {
        $rotationService = app(RotationService::class);

        // 1. Aplicar rotación inicial a Materia A
        $rotationService->applyRotation($this->rotationGroup->id, $this->period1->id, $this->csA->id);

        $esA = EnrollmentSubject::where('enrollment_id', $this->enrollment->id)
            ->where('course_subject_id', $this->csA->id)
            ->where('period_id', $this->period1->id)
            ->first();
        $this->assertEquals('ENROLLED', $esA->status);
        $this->assertTrue((bool)$esA->is_active);

        // 2. Re-rotar a Materia B SIN notas ni PeriodResult
        $result = $rotationService->applyRotation($this->rotationGroup->id, $this->period1->id, $this->csB->id);
        $this->assertTrue($result['success']);

        // 3. Materia A queda DROPPED e inactiva
        $esAFresh = EnrollmentSubject::find($esA->id);
        $this->assertEquals('DROPPED', $esAFresh->status);
        $this->assertFalse((bool)$esAFresh->is_active);

        // 4. Materia B queda ENROLLED y activa
        $esB = EnrollmentSubject::where('enrollment_id', $this->enrollment->id)
            ->where('course_subject_id', $this->csB->id)
            ->where('period_id', $this->period1->id)
            ->first();
        $this->assertNotNull($esB);
        $this->assertEquals('ENROLLED', $esB->status);
        $this->assertTrue((bool)$esB->is_active);
    }

    /**
     * 4. test_re_rotation_is_blocked_when_period_is_closed
     * Período CLOSED.
     * Intentar rotar -> debe rechazarse con ValidationException.
     * No deben modificarse EnrollmentSubject.
     */
    public function test_re_rotation_is_blocked_when_period_is_closed(): void
    {
        $rotationService = app(RotationService::class);

        // 1. Aplicar rotación inicial en período abierto
        $rotationService->applyRotation($this->rotationGroup->id, $this->period1->id, $this->csA->id);

        $esA = EnrollmentSubject::where('enrollment_id', $this->enrollment->id)
            ->where('course_subject_id', $this->csA->id)
            ->where('period_id', $this->period1->id)
            ->first();

        // 2. Cerrar el período
        $this->period1->update(['status' => 'CLOSED']);

        // 3. Intentar rotar a Materia B
        $thrown = false;
        try {
            $rotationService->applyRotation($this->rotationGroup->id, $this->period1->id, $this->csB->id);
        } catch (ValidationException $e) {
            $thrown = true;
            $this->assertArrayHasKey('period_id', $e->errors());
            $this->assertStringContainsString('período cerrado', $e->errors()['period_id'][0]);
        }

        $this->assertTrue($thrown, 'applyRotation debió ser rechazada por período cerrado');

        // 4. Confirmar que no se modificó ningún EnrollmentSubject
        $esAFresh = EnrollmentSubject::find($esA->id);
        $this->assertEquals('ENROLLED', $esAFresh->status);
        $this->assertTrue((bool)$esAFresh->is_active);

        $this->assertDatabaseMissing('enrollment_subjects', [
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csB->id,
            'period_id'         => $this->period1->id,
        ]);
    }

    /**
     * 5. test_scenario_c_transaction_rolls_back_when_apply_rotation_fails
     * Verificación de Transaccionalidad (Rollback).
     * Si ocurre un error durante applyRotation (por ejemplo, falta AcademicAssignment para la materia destino),
     * la transacción se revierte por completo y la materia previa NO pasa a DROPPED.
     */
    public function test_scenario_c_transaction_rolls_back_when_apply_rotation_fails(): void
    {
        $rotationService = app(RotationService::class);

        // 1. Aplicar rotación inicial a Materia A en Periodo 1
        $rotationService->applyRotation($this->rotationGroup->id, $this->period1->id, $this->csA->id);

        $esA = EnrollmentSubject::where('enrollment_id', $this->enrollment->id)
            ->where('course_subject_id', $this->csA->id)
            ->where('period_id', $this->period1->id)
            ->first();
        $this->assertEquals('ENROLLED', $esA->status);
        $this->assertTrue((bool)$esA->is_active);

        // 2. Crear una tercera materia C en el grupo de rotación, pero SIN AcademicAssignment (sin docente)
        $subjC = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $this->area->id, 'name' => 'Cerámica', 'code' => 'CER6', 'is_active' => true]);
        $csC = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subjC->id, 'is_required' => true, 'is_active' => true]);
        RotationGroupSubject::create(['rotation_group_id' => $this->rotationGroup->id, 'course_subject_id' => $csC->id, 'rotation_order' => 3, 'is_active' => true]);

        // 3. Intentar re-rotar a Materia C -> debe fallar porque no tiene AcademicAssignment
        $thrown = false;
        try {
            $rotationService->applyRotation($this->rotationGroup->id, $this->period1->id, $csC->id);
        } catch (ValidationException $e) {
            $thrown = true;
            $this->assertArrayHasKey('course_subject_id', $e->errors());
        }

        $this->assertTrue($thrown, 'applyRotation debió lanzar ValidationException');

        // 4. Confirmar que la transacción revirtió: Materia A sigue ENROLLED y activa
        $esAFresh = EnrollmentSubject::find($esA->id);
        $this->assertEquals('ENROLLED', $esAFresh->status, 'La transacción debió revertir y conservar ENROLLED');
        $this->assertTrue((bool)$esAFresh->is_active, 'La transacción debió revertir y conservar is_active en true');

        // Y no se creó ningún EnrollmentSubject para Materia C
        $this->assertDatabaseMissing('enrollment_subjects', [
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $csC->id,
            'period_id'         => $this->period1->id,
        ]);
    }
}
