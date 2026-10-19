<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\PeriodResult;
use App\Models\Role;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Academic\RotationService;
use App\Services\ActivityGradebookService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LateEnrollmentRotationSyncTest extends TestCase
{
    use RefreshDatabase;

    private Institution $instA;
    private Institution $instB;
    private User $adminA;
    private User $teacherUserTec;
    private User $teacherUserArt;
    private Teacher $teacherTec;
    private Teacher $teacherArt;
    private AcademicYear $academicYear;
    private GradingSystem $gradingSystem;
    private Course $course;
    private Section $sectionA;
    private Section $sectionB;
    private CourseSubject $csTec;
    private CourseSubject $csArt;
    private RotationGroup $groupA;
    private RotationGroup $groupB;
    private Period $p1;
    private Period $p2;
    private Period $p3;
    private Period $p4;
    private AcademicAssignment $assignTec;
    private AcademicAssignment $assignArt;
    private Enrollment $enrollmentRegular;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        $roleTeacher = Role::where('name', 'DOCENTE')->first();

        // 1. Instituciones
        $this->instA = Institution::factory()->create(['name' => 'Colegio Alfa']);
        $this->instB = Institution::factory()->create(['name' => 'Colegio Beta']);

        // 2. Usuarios
        $this->adminA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->adminA->roles()->attach($roleAdmin->id);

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

        // 3. Sistema de Calificación y Año
        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Sistema Numérico',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 1,
            'is_active'      => true,
        ]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'year'              => 2026,
            'grading_system_id' => $this->gradingSystem->id,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        // 4. Períodos
        $this->p1 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Periodo 1',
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
            'name'             => 'Periodo 2',
            'number'           => 2,
            'percentage'       => 25.0,
            'start_date'       => '2026-04-01',
            'end_date'         => '2026-06-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->p3 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Periodo 3',
            'number'           => 3,
            'percentage'       => 25.0,
            'start_date'       => '2026-06-16',
            'end_date'         => '2026-09-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->p4 = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Periodo 4',
            'number'           => 4,
            'percentage'       => 25.0,
            'start_date'       => '2026-09-16',
            'end_date'         => '2026-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 5. Estructura Académica
        $this->course = Course::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Grado Noveno',
            'level'          => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->sectionA = Section::create([
            'institution_id'   => $this->instA->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9-A',
            'is_active'        => true,
        ]);

        $this->sectionB = Section::create([
            'institution_id'   => $this->instA->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9-B',
            'is_active'        => true,
        ]);

        $area = Area::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Área Técnica',
            'is_active'      => true,
        ]);

        $subTec = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $area->id, 'name' => 'Tecnología', 'code' => 'TEC6', 'is_active' => true]);
        $subArt = Subject::create(['institution_id' => $this->instA->id, 'area_id' => $area->id, 'name' => 'Artes', 'code' => 'ART6', 'is_active' => true]);

        $this->csTec = CourseSubject::create(['institution_id' => $this->instA->id, 'course_id' => $this->course->id, 'subject_id' => $subTec->id, 'hours_per_week' => 2, 'is_active' => true]);
        $this->csArt = CourseSubject::create(['institution_id' => $this->instA->id, 'course_id' => $this->course->id, 'subject_id' => $subArt->id, 'hours_per_week' => 2, 'is_active' => true]);

        // 6. Grupos de Rotación
        $this->groupA = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id'     => $this->sectionA->id,
            'name'           => 'Grupo A',
            'is_active'      => true,
        ]);

        $this->groupB = RotationGroup::create([
            'institution_id' => $this->instA->id,
            'section_id'     => $this->sectionA->id,
            'name'           => 'Grupo B',
            'is_active'      => true,
        ]);

        RotationGroupSubject::create(['rotation_group_id' => $this->groupA->id, 'course_subject_id' => $this->csTec->id, 'rotation_order' => 1, 'is_active' => true]);
        RotationGroupSubject::create(['rotation_group_id' => $this->groupA->id, 'course_subject_id' => $this->csArt->id, 'rotation_order' => 2, 'is_active' => true]);

        RotationGroupSubject::create(['rotation_group_id' => $this->groupB->id, 'course_subject_id' => $this->csArt->id, 'rotation_order' => 1, 'is_active' => true]);
        RotationGroupSubject::create(['rotation_group_id' => $this->groupB->id, 'course_subject_id' => $this->csTec->id, 'rotation_order' => 2, 'is_active' => true]);

        // 7. Asignaciones Docentes
        $this->assignTec = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherTec->id,
            'course_subject_id' => $this->csTec->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->sectionA->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        $this->assignArt = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherArt->id,
            'course_subject_id' => $this->csArt->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->sectionA->id,
            'rotation_group_id' => $this->groupA->id,
            'is_active'         => true,
        ]);

        // 8. Estudiante regular matriculado en enero
        $this->enrollmentRegular = $this->createStudentWithEnrollment('DOC-REG-01', 'Estudiante', 'Regular', '2026-01-16');

        // Asignar estudiante regular al Grupo A
        EnrollmentRotationGroup::create([
            'rotation_group_id' => $this->groupA->id,
            'enrollment_id'     => $this->enrollmentRegular->id,
            'is_active'         => true,
        ]);

        // Aplicar rotación inicial: P1 -> Tecnología para Grupo A (se propaga a P2, P3, P4)
        app(RotationService::class)->applyRotation($this->groupA->id, $this->p1->id, $this->csTec->id);
    }

    private function createStudentWithEnrollment(string $doc, string $fn, string $ln, string $date, ?Section $section = null, ?Institution $inst = null): Enrollment
    {
        $inst = $inst ?? $this->instA;
        $section = $section ?? $this->sectionA;

        $user = User::factory()->create([
            'institution_id' => $inst->id,
            'first_name'     => $fn,
            'last_name'      => $ln,
        ]);
        $student = Student::create([
            'institution_id' => $inst->id,
            'user_id'        => $user->id,
            'document'       => $doc,
            'is_active'      => true,
        ]);
        return Enrollment::create([
            'institution_id'   => $inst->id,
            'student_id'       => $student->id,
            'section_id'       => $section->id,
            'academic_year_id' => $section->academic_year_id,
            'enrollment_date'  => $date,
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);
    }

    /**
     * CASO 1: Un estudiante de ingreso tardío agregado a un grupo recibe las relaciones de rotación que correspondan.
     */
    public function test_1_late_enrollment_student_added_to_rotation_group_receives_rotation_subjects(): void
    {
        // Estudiante matriculado tardíamente en P2 (10 de mayo de 2026)
        $lateStudent = $this->createStudentWithEnrollment('LATE-01', 'Sofia', 'Tardía', '2026-05-10');

        // Sincronizar el grupo incluyendo al nuevo estudiante
        $response = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/students/sync", [
            'enrollment_ids' => [$this->enrollmentRegular->id, $lateStudent->id]
        ]);
        $response->assertStatus(200);

        // Verificar que en P2 el estudiante tardío tiene EnrollmentSubject para Tecnología
        $esP2 = EnrollmentSubject::where('enrollment_id', $lateStudent->id)
            ->where('period_id', $this->p2->id)
            ->where('course_subject_id', $this->csTec->id)
            ->where('type', 'ROTATION')
            ->where('status', 'ENROLLED')
            ->where('is_active', true)
            ->first();

        $this->assertNotNull($esP2, 'El estudiante de ingreso tardío debe tener relación de rotación en P2');

        // Verificar que aparece en getEnrollments(P2)
        $p2EnrollmentIds = $this->assignTec->getEnrollments($this->p2->id)->pluck('id');
        $this->assertTrue($p2EnrollmentIds->contains($lateStudent->id), 'El estudiante tardío debe aparecer en getEnrollments(P2)');
    }

    /**
     * CASO 2: La operación repetida no duplica relaciones (idempotencia).
     */
    public function test_2_repeated_operation_does_not_duplicate_relations(): void
    {
        $lateStudent = $this->createStudentWithEnrollment('LATE-02', 'Idem', 'Potente', '2026-05-10');

        // Primera sincronización
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/students/sync", [
            'enrollment_ids' => [$this->enrollmentRegular->id, $lateStudent->id]
        ])->assertStatus(200);

        $initialCount = EnrollmentSubject::where('enrollment_id', $lateStudent->id)->count();

        // Segunda sincronización (repetida)
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/students/sync", [
            'enrollment_ids' => [$this->enrollmentRegular->id, $lateStudent->id]
        ])->assertStatus(200);

        $afterCount = EnrollmentSubject::where('enrollment_id', $lateStudent->id)->count();
        $this->assertEquals($initialCount, $afterCount, 'La sincronización repetida no debe duplicar registros');
    }

    /**
     * CASO 3: El estudiante no recibe relaciones para períodos anteriores a su ingreso.
     */
    public function test_3_student_does_not_receive_relations_for_periods_prior_to_enrollment(): void
    {
        // Ingresó en P2 (10 de mayo de 2026). P1 terminó el 31 de marzo de 2026.
        $lateStudent = $this->createStudentWithEnrollment('LATE-03', 'Pedro', 'Periodo2', '2026-05-10');

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/students/sync", [
            'enrollment_ids' => [$this->enrollmentRegular->id, $lateStudent->id]
        ])->assertStatus(200);

        // En P1 no debe existir EnrollmentSubject de rotación
        $esP1 = EnrollmentSubject::where('enrollment_id', $lateStudent->id)
            ->where('period_id', $this->p1->id)
            ->where('type', 'ROTATION')
            ->exists();

        $this->assertFalse($esP1, 'El estudiante de ingreso tardío NO debe recibir relación de rotación para P1');

        // En getEnrollments(P1) NO debe aparecer
        $p1EnrollmentIds = $this->assignTec->getEnrollments($this->p1->id)->pluck('id');
        $this->assertFalse($p1EnrollmentIds->contains($lateStudent->id), 'No debe aparecer en P1');
    }

    /**
     * CASO 4: No se crean relaciones para materias que no pertenecen a su grupo.
     */
    public function test_4_no_relations_created_for_subjects_not_belonging_to_group(): void
    {
        $lateStudent = $this->createStudentWithEnrollment('LATE-04', 'Ana', 'GrupoA', '2026-05-10');

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/students/sync", [
            'enrollment_ids' => [$this->enrollmentRegular->id, $lateStudent->id]
        ])->assertStatus(200);

        // El Grupo A tiene actualmente Tecnología en P2. NO debe tener Artes en P2.
        $esOther = EnrollmentSubject::where('enrollment_id', $lateStudent->id)
            ->where('period_id', $this->p2->id)
            ->where('course_subject_id', $this->csArt->id)
            ->exists();

        $this->assertFalse($esOther, 'No debe crearse relación para una materia que no corresponde al grupo en P2');
    }

    /**
     * CASO 5: Un estudiante de otra sección o institución es rechazado o excluido según las reglas existentes.
     */
    public function test_5_student_from_another_section_or_institution_is_rejected(): void
    {
        // Estudiante de otra sección (9-B)
        $studentOtherSection = $this->createStudentWithEnrollment('OTHER-SEC', 'Luis', 'SeccionB', '2026-01-16', $this->sectionB);

        $response = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/students/sync", [
            'enrollment_ids' => [$this->enrollmentRegular->id, $studentOtherSection->id]
        ]);
        $response->assertStatus(422);

        // Estudiante de otra institución
        $sectionInstB = Section::create([
            'institution_id'   => $this->instB->id,
            'course_id'        => Course::create(['institution_id' => $this->instB->id, 'name' => 'Grado B', 'level' => 'SECUNDARIA', 'academic_stage' => 'BASIC_SECONDARY', 'is_active' => true])->id,
            'academic_year_id' => AcademicYear::create([
                'institution_id' => $this->instB->id,
                'year' => 2026,
                'grading_system_id' => GradingSystem::create(['institution_id' => $this->instB->id, 'name' => 'S', 'type' => 'QUANTITATIVE', 'min_value' => 1, 'max_value' => 5, 'passing_score' => 3, 'decimal_places' => 1, 'is_active' => true])->id,
                'status' => 'ACTIVE',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'is_active' => true,
            ])->id,
            'name' => 'B-1',
            'is_active' => true,
        ]);
        $studentOtherInst = $this->createStudentWithEnrollment('OTHER-INST', 'Maria', 'InstB', '2026-01-16', $sectionInstB, $this->instB);

        $responseInst = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/students/sync", [
            'enrollment_ids' => [$this->enrollmentRegular->id, $studentOtherInst->id]
        ]);
        $responseInst->assertStatus(422);
    }

    /**
     * CASO 6: Una matrícula inactiva no recibe nuevas relaciones.
     */
    public function test_6_inactive_enrollment_does_not_receive_relations(): void
    {
        $inactiveStudent = $this->createStudentWithEnrollment('INACTIVE-01', 'Inactivo', 'User', '2026-01-16');
        $inactiveStudent->update(['is_active' => false]);

        $response = $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/students/sync", [
            'enrollment_ids' => [$this->enrollmentRegular->id, $inactiveStudent->id]
        ]);
        $response->assertStatus(422);

        $hasRotation = EnrollmentSubject::where('enrollment_id', $inactiveStudent->id)->where('type', 'ROTATION')->exists();
        $this->assertFalse($hasRotation, 'Una matrícula inactiva no debe recibir relaciones de rotación');
    }

    /**
     * CASO 7: Las notas y calificaciones existentes permanecen intactas.
     */
    public function test_7_existing_grades_remain_intact(): void
    {
        // Crear actividad y calificación para el estudiante regular en P1
        $activity = Activity::create([
            'institution_id'   => $this->instA->id,
            'assignment_id'    => $this->assignTec->id,
            'period_id'        => $this->p1->id,
            'name'             => 'Examen P1',
            'type'             => 'EXAM',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $grade = Grade::create([
            'institution_id' => $this->instA->id,
            'activity_id'    => $activity->id,
            'enrollment_id'  => $this->enrollmentRegular->id,
            'graded_by'      => $this->teacherUserTec->id,
            'value'          => 4.5,
        ]);

        // Sincronizar agregando un estudiante tardío
        $lateStudent = $this->createStudentWithEnrollment('LATE-07', 'Mateo', 'Notas', '2026-05-10');
        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/students/sync", [
            'enrollment_ids' => [$this->enrollmentRegular->id, $lateStudent->id]
        ])->assertStatus(200);

        // La nota del estudiante regular sigue intacta
        $this->assertDatabaseHas('grades', [
            'id'            => $grade->id,
            'enrollment_id' => $this->enrollmentRegular->id,
            'value'         => 4.5,
        ]);
    }

    /**
     * CASO 8: Los estudiantes previamente asignados al grupo siguen apareciendo correctamente.
     */
    public function test_8_previously_assigned_students_remain_visible(): void
    {
        $lateStudent = $this->createStudentWithEnrollment('LATE-08', 'Camila', 'Previa', '2026-05-10');

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/students/sync", [
            'enrollment_ids' => [$this->enrollmentRegular->id, $lateStudent->id]
        ])->assertStatus(200);

        $enrollmentsP1 = $this->assignTec->getEnrollments($this->p1->id)->pluck('id');
        $this->assertTrue($enrollmentsP1->contains($this->enrollmentRegular->id), 'Estudiante regular sigue en P1');

        $enrollmentsP2 = $this->assignTec->getEnrollments($this->p2->id)->pluck('id');
        $this->assertTrue($enrollmentsP2->contains($this->enrollmentRegular->id), 'Estudiante regular sigue en P2');
        $this->assertTrue($enrollmentsP2->contains($lateStudent->id), 'Estudiante tardío aparece en P2');
    }

    /**
     * CASO 9: La lógica de materias normales conserva el comportamiento anterior.
     */
    public function test_9_normal_subjects_logic_preserves_behavior(): void
    {
        // Materia regular
        $subMat = Subject::create(['institution_id' => $this->instA->id, 'area_id' => Area::first()->id, 'name' => 'Matemáticas', 'code' => 'MAT6', 'is_active' => true]);
        $csMat = CourseSubject::create(['institution_id' => $this->instA->id, 'course_id' => $this->course->id, 'subject_id' => $subMat->id, 'hours_per_week' => 4, 'is_active' => true]);

        $assignMat = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'teacher_id'        => $this->teacherTec->id,
            'course_subject_id' => $csMat->id,
            'academic_year_id'  => $this->academicYear->id,
            'section_id'        => $this->sectionA->id,
            'rotation_group_id' => null, // Regular
            'is_active'         => true,
        ]);

        $actMatP1 = Activity::create([
            'institution_id'   => $this->instA->id,
            'assignment_id'    => $assignMat->id,
            'period_id'        => $this->p1->id,
            'name'             => 'Taller Mat P1',
            'type'             => 'WORK',
            'percentage'       => 100.0,
            'max_score'        => 5.0,
            'calculation_type' => 'PERCENTAGE',
            'is_active'        => true,
        ]);

        $lateStudent = $this->createStudentWithEnrollment('LATE-09', 'David', 'Normales', '2026-05-10');

        $gradebookService = app(ActivityGradebookService::class);
        $gradebookP1 = $gradebookService->getGradebook($actMatP1);
        $studentsP1 = collect($gradebookP1['students'])->pluck('enrollment_id');

        $this->assertTrue($studentsP1->contains($this->enrollmentRegular->id), 'Regular sí aparece en P1');
        $this->assertFalse($studentsP1->contains($lateStudent->id), 'Tardío NO aparece en P1 de materia normal por wasEnrolledInPeriod');
    }

    /**
     * CASO 10: Los períodos cerrados mantienen el comportamiento definido por el sistema.
     */
    public function test_10_closed_periods_do_not_receive_new_relations(): void
    {
        // Cerrar Período 2
        $this->p2->update(['status' => 'CLOSED']);

        $lateStudent = $this->createStudentWithEnrollment('LATE-10', 'Elena', 'Cerrado', '2026-05-10');

        $this->actingAs($this->adminA)->postJson("/api/rotation-groups/{$this->groupA->id}/students/sync", [
            'enrollment_ids' => [$this->enrollmentRegular->id, $lateStudent->id]
        ])->assertStatus(200);

        // En P2 (cerrado) no debe haberse creado EnrollmentSubject
        $esP2 = EnrollmentSubject::where('enrollment_id', $lateStudent->id)
            ->where('period_id', $this->p2->id)
            ->where('type', 'ROTATION')
            ->exists();

        $this->assertFalse($esP2, 'No se deben crear relaciones de rotación en períodos cerrados');

        // En P3 (abierto) sí debe haberse creado por propagación
        $esP3 = EnrollmentSubject::where('enrollment_id', $lateStudent->id)
            ->where('period_id', $this->p3->id)
            ->where('type', 'ROTATION')
            ->where('is_active', true)
            ->exists();

        $this->assertTrue($esP3, 'En P3 (abierto) sí se debe crear la relación de rotación');
    }
}
