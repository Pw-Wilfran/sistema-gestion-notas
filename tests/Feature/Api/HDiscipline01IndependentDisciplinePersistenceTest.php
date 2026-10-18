<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\DisciplineResult;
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
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HDiscipline01IndependentDisciplinePersistenceTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institutionA;
    protected Institution $institutionB;
    protected GradingSystem $gradingSystemA;
    protected GradingScale $scaleBajo;
    protected GradingScale $scaleBasico;
    protected GradingScale $scaleAlto;
    protected GradingScale $scaleSuperior;
    protected AcademicYear $academicYearA;
    protected Course $courseA;
    protected Section $sectionA1;
    protected Section $sectionA2;
    protected Enrollment $enrollmentA1;
    protected Enrollment $enrollmentA2;

    protected User $userDirectorA1;
    protected Teacher $teacherDirectorA1;

    protected User $userDirectorA2;
    protected Teacher $teacherDirectorA2;

    protected User $userTeacherNotDirector;
    protected Teacher $teacherNotDirector;

    protected User $userDirectorInstB;
    protected Teacher $teacherDirectorInstB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        // 1. Institución A
        $this->institutionA = Institution::create([
            'name'          => 'Institución Educativa Central A',
            'official_name' => 'Institución Educativa Central de Pruebas A',
            'city'          => 'Santander de Quilichao',
            'department'    => 'Cauca',
            'is_active'     => true,
        ]);

        // 2. Institución B
        $this->institutionB = Institution::create([
            'name'          => 'Institución Educativa Foránea B',
            'official_name' => 'Institución Educativa Foránea B',
            'city'          => 'Popayán',
            'department'    => 'Cauca',
            'is_active'     => true,
        ]);

        // 3. Sistema de Calificación Institución A (0.0 a 5.0, 1 decimal)
        $this->gradingSystemA = GradingSystem::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Sistema Decimal 0-5',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 1,
            'is_active'      => true,
        ]);

        $this->scaleBajo = GradingScale::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'name'              => 'Bajo',
            'abbreviation'      => 'BJ',
            'min_score'         => 0.0,
            'max_score'         => 2.9,
            'order'             => 1,
            'is_passing'        => false,
        ]);

        $this->scaleBasico = GradingScale::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'name'              => 'Básico',
            'abbreviation'      => 'BS',
            'min_score'         => 3.0,
            'max_score'         => 3.9,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        $this->scaleAlto = GradingScale::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'name'              => 'Alto',
            'abbreviation'      => 'AT',
            'min_score'         => 4.0,
            'max_score'         => 4.5,
            'order'             => 3,
            'is_passing'        => true,
        ]);

        $this->scaleSuperior = GradingScale::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'name'              => 'Superior',
            'abbreviation'      => 'SP',
            'min_score'         => 4.6,
            'max_score'         => 5.0,
            'order'             => 4,
            'is_passing'        => true,
        ]);

        // 4. Año Académico en Institución A
        $this->academicYearA = AcademicYear::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2026,
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        // 5. Curso
        $this->courseA = Course::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Grado 9°',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        // 6. Docente 1 (Director de Sección A1)
        $this->userDirectorA1 = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Director',
            'last_name'      => 'Seccion Uno',
            'email'          => 'director.uno@ieti.edu.co',
            'username'       => 'director.uno',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->userDirectorA1->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        $this->teacherDirectorA1 = Teacher::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->userDirectorA1->id,
            'document'       => 'DOC-DIR-1',
            'is_active'      => true,
        ]);

        // 7. Docente 2 (Director de Sección A2)
        $this->userDirectorA2 = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Director',
            'last_name'      => 'Seccion Dos',
            'email'          => 'director.dos@ieti.edu.co',
            'username'       => 'director.dos',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->userDirectorA2->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        $this->teacherDirectorA2 = Teacher::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->userDirectorA2->id,
            'document'       => 'DOC-DIR-2',
            'is_active'      => true,
        ]);

        // 8. Docente 3 (Docente sin dirección de grupo)
        $this->userTeacherNotDirector = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Docente',
            'last_name'      => 'Comun',
            'email'          => 'docente.comun@ieti.edu.co',
            'username'       => 'docente.comun',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->userTeacherNotDirector->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        $this->teacherNotDirector = Teacher::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->userTeacherNotDirector->id,
            'document'       => 'DOC-COMUN',
            'is_active'      => true,
        ]);

        // 9. Docente Institución B
        $this->userDirectorInstB = User::create([
            'institution_id' => $this->institutionB->id,
            'first_name'     => 'Director',
            'last_name'      => 'Inst B',
            'email'          => 'director@instb.edu.co',
            'username'       => 'director.instb',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->userDirectorInstB->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        $this->teacherDirectorInstB = Teacher::create([
            'institution_id' => $this->institutionB->id,
            'user_id'        => $this->userDirectorInstB->id,
            'document'       => 'DOC-INST-B',
            'is_active'      => true,
        ]);

        // 10. Secciones
        $this->sectionA1 = Section::create([
            'institution_id'      => $this->institutionA->id,
            'course_id'           => $this->courseA->id,
            'academic_year_id'    => $this->academicYearA->id,
            'director_teacher_id' => $this->teacherDirectorA1->id,
            'name'                => '9-1',
            'shift'               => 'MORNING',
            'capacity'            => 35,
            'is_active'           => true,
        ]);

        $this->sectionA2 = Section::create([
            'institution_id'      => $this->institutionA->id,
            'course_id'           => $this->courseA->id,
            'academic_year_id'    => $this->academicYearA->id,
            'director_teacher_id' => $this->teacherDirectorA2->id,
            'name'                => '9-2',
            'shift'               => 'AFTERNOON',
            'capacity'            => 35,
            'is_active'           => true,
        ]);

        // 11. Estudiantes y Matrículas
        $uStudent1 = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Juan',
            'last_name'      => 'Estudiante Uno',
            'email'          => 'juan1@ieti.edu.co',
            'username'       => 'juan1',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $uStudent1->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);
        $student1 = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $uStudent1->id,
            'document'       => 'STU-1001',
            'is_active'      => true,
        ]);
        $this->enrollmentA1 = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $student1->id,
            'academic_year_id' => $this->academicYearA->id,
            'section_id'       => $this->sectionA1->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        $uStudent2 = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Pedro',
            'last_name'      => 'Estudiante Dos',
            'email'          => 'pedro2@ieti.edu.co',
            'username'       => 'pedro2',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $uStudent2->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);
        $student2 = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $uStudent2->id,
            'document'       => 'STU-1002',
            'is_active'      => true,
        ]);
        $this->enrollmentA2 = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $student2->id,
            'academic_year_id' => $this->academicYearA->id,
            'section_id'       => $this->sectionA2->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);
    }

    /**
     * TEST 1: El director vigente puede registrar una calificación válida.
     */
    public function test_01_assigned_director_can_register_valid_discipline_score(): void
    {
        $response = $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.5,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.enrollment_id', $this->enrollmentA1->id)
            ->assertJsonPath('data.score', 4.5)
            ->assertJsonPath('data.scale_name', 'Alto')
            ->assertJsonPath('data.teacher_id', $this->teacherDirectorA1->id);

        $this->assertDatabaseHas('discipline_results', [
            'enrollment_id' => $this->enrollmentA1->id,
            'teacher_id'    => $this->teacherDirectorA1->id,
            'score'         => 4.5,
        ]);
    }

    /**
     * TEST 2: El director puede actualizar su calificación sin crear registros duplicados (idempotencia).
     */
    public function test_02_assigned_director_can_update_discipline_score_idempotently(): void
    {
        // Registro inicial
        $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 3.5,
            ])->assertStatus(200);

        $countInitial = DisciplineResult::where('enrollment_id', $this->enrollmentA1->id)->count();
        $this->assertEquals(1, $countInitial);

        // Actualización
        $response = $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.8,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.score', 4.8)
            ->assertJsonPath('data.scale_name', 'Superior');

        $countAfter = DisciplineResult::where('enrollment_id', $this->enrollmentA1->id)->count();
        $this->assertEquals(1, $countAfter);

        $this->assertEquals(4.8, DisciplineResult::where('enrollment_id', $this->enrollmentA1->id)->first()->score);
    }

    /**
     * TEST 3: Un docente que no es director de la sección recibe 403 Forbidden.
     */
    public function test_03_teacher_who_is_not_director_receives_forbidden(): void
    {
        $response = $this->actingAs($this->userTeacherNotDirector)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.0,
            ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('discipline_results', [
            'enrollment_id' => $this->enrollmentA1->id,
        ]);
    }

    /**
     * TEST 4: Un director de otra sección recibe 403 Forbidden al intentar registrar en sección ajena.
     */
    public function test_04_director_of_another_section_receives_forbidden(): void
    {
        // El director de la sección A2 intenta calificar la matrícula de la sección A1
        $response = $this->actingAs($this->userDirectorA2)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.0,
            ]);

        $response->assertStatus(403);
    }

    /**
     * TEST 5: Un usuario de otra institución no puede consultar ni modificar el registro.
     */
    public function test_05_user_from_another_institution_receives_forbidden(): void
    {
        // Intento de guardado
        $responseWrite = $this->actingAs($this->userDirectorInstB)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.0,
            ]);
        $this->assertTrue(in_array($responseWrite->status(), [403, 404]), "Debe retornar 403 o 404 por aislamiento multi-institución");

        // Intento de consulta
        $responseRead = $this->actingAs($this->userDirectorInstB)
            ->getJson("/api/enrollments/{$this->enrollmentA1->id}/discipline");
        $this->assertTrue(in_array($responseRead->status(), [403, 404]), "Debe retornar 403 o 404 por aislamiento multi-institución");
    }

    /**
     * TEST 6: Cambiar el director de grupo transfiere el permiso al nuevo director y revoca al anterior.
     */
    public function test_06_changing_section_director_transfers_permission_to_new_director(): void
    {
        // Director 1 califica
        $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 3.5,
            ])->assertStatus(200);

        // Se reasigna la dirección de la sección A1 al docente 3
        $this->sectionA1->update([
            'director_teacher_id' => $this->teacherNotDirector->id,
        ]);

        // Director 1 ahora es revocado
        $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.0,
            ])->assertStatus(403);

        // Nuevo director ahora tiene autorización
        $responseNew = $this->actingAs($this->userTeacherNotDirector)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.2,
            ]);

        $responseNew->assertStatus(200)
            ->assertJsonPath('data.score', 4.2)
            ->assertJsonPath('data.teacher_id', $this->teacherNotDirector->id);
    }

    /**
     * TEST 7: Una calificación ausente se representa como null, nunca como cero.
     */
    public function test_07_absent_discipline_score_is_represented_as_null_not_zero(): void
    {
        $this->assertNull($this->enrollmentA1->disciplineResult);

        $response = $this->actingAs($this->userDirectorA1)
            ->getJson("/api/enrollments/{$this->enrollmentA1->id}/discipline");

        $response->assertStatus(200)
            ->assertJson([
                'data' => null,
            ]);

        // Aseguramos que data no contenga score 0
        $this->assertNull($response->json('data'));
    }

    /**
     * TEST 8: Se rechazan valores fuera del rango y decimales no permitidos (422).
     */
    public function test_08_out_of_range_or_invalid_decimals_are_rejected(): void
    {
        // Menor al mínimo permitido (min_value = 0.0)
        $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => -0.5,
            ])->assertStatus(422)
            ->assertJsonValidationErrors(['score']);

        // Mayor al máximo permitido (max_value = 5.0)
        $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 5.5,
            ])->assertStatus(422)
            ->assertJsonValidationErrors(['score']);

        // Más decimales de los configurados (decimal_places = 1, enviamos 2)
        $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.25,
            ])->assertStatus(422)
            ->assertJsonValidationErrors(['score']);
    }

    /**
     * TEST 9: La operación funciona sin depender de que exista FinalResult.
     */
    public function test_09_discipline_works_when_final_result_does_not_exist(): void
    {
        $this->assertNull($this->enrollmentA1->finalResult);

        $response = $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.0,
            ]);

        $response->assertStatus(200);
        $this->assertNull($this->enrollmentA1->fresh()->finalResult);
        $this->assertNotNull($this->enrollmentA1->fresh()->disciplineResult);
    }

    /**
     * TEST 10: La calificación persiste cuando se invalida o elimina FinalResult mediante PeriodResultObserver.
     */
    public function test_10_discipline_persists_when_final_result_is_deleted_by_observer(): void
    {
        // 1. Crear estructura académica dependiente
        $area = Area::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Ciencias Naturales',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $this->institutionA->id,
            'area_id'        => $area->id,
            'name'           => 'Biología',
            'code'           => 'BIO',
            'is_active'      => true,
        ]);

        $cs = CourseSubject::create([
            'institution_id' => $this->institutionA->id,
            'course_id'      => $this->courseA->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 3,
        ]);

        $period = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'name'             => 'Periodo 1',
            'number'           => 1,
            'percentage'       => 25.00,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $periodResult = PeriodResult::create([
            'institution_id'    => $this->institutionA->id,
            'enrollment_id'     => $this->enrollmentA1->id,
            'period_id'         => $period->id,
            'course_subject_id' => $cs->id,
            'grading_scale_id'  => $this->scaleAlto->id,
            'subject_average'   => 4.2,
            'approval_status'   => 'APPROVED',
        ]);

        $finalSubjectResult = FinalSubjectResult::create([
            'institution_id'    => $this->institutionA->id,
            'enrollment_id'     => $this->enrollmentA1->id,
            'course_subject_id' => $cs->id,
            'grading_scale_id'  => $this->scaleAlto->id,
            'final_average'     => 4.2,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        $finalResult = FinalResult::create([
            'institution_id'   => $this->institutionA->id,
            'enrollment_id'    => $this->enrollmentA1->id,
            'grading_scale_id' => $this->scaleAlto->id,
            'final_average'    => 4.2,
            'final_status'     => 'APPROVED',
            'is_promoted'      => true,
            'failed_subjects'  => 0,
        ]);

        // 2. Guardar disciplina
        $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.5,
            ])->assertStatus(200);

        $this->assertNotNull(FinalSubjectResult::find($finalSubjectResult->id));
        $this->assertNotNull(FinalResult::find($finalResult->id));
        $this->assertNotNull(DisciplineResult::where('enrollment_id', $this->enrollmentA1->id)->first());

        // 3. Provocar la invalidación REAL eliminando PeriodResult (dispara PeriodResultObserver::deleted)
        $periodResult->delete();

        // 4. El observer debió invalidar/eliminar tanto FinalSubjectResult como FinalResult
        $this->assertNull(FinalSubjectResult::find($finalSubjectResult->id));
        $this->assertNull(FinalResult::find($finalResult->id));

        // 5. DisciplineResult SOBREVIVE intacto con su calificación original
        $disciplineAfter = DisciplineResult::where('enrollment_id', $this->enrollmentA1->id)->first();
        $this->assertNotNull($disciplineAfter);
        $this->assertEquals(4.5, $disciplineAfter->score);
    }

    /**
     * TEST 11: Disciplina no altera promedios académicos, ranking, materias perdidas ni promoción.
     */
    public function test_11_discipline_does_not_alter_academic_averages_ranking_failed_subjects_or_promotion(): void
    {
        $area = Area::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Matemáticas',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $this->institutionA->id,
            'area_id'        => $area->id,
            'name'           => 'Álgebra',
            'code'           => 'ALG',
            'is_active'      => true,
        ]);

        $cs = CourseSubject::create([
            'institution_id' => $this->institutionA->id,
            'course_id'      => $this->courseA->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
        ]);

        // Crear resultados académicos oficiales
        FinalSubjectResult::create([
            'institution_id'    => $this->institutionA->id,
            'enrollment_id'     => $this->enrollmentA1->id,
            'course_subject_id' => $cs->id,
            'grading_scale_id'  => $this->scaleAlto->id,
            'final_average'     => 4.0,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        $finalResult = FinalResult::create([
            'institution_id'   => $this->institutionA->id,
            'enrollment_id'    => $this->enrollmentA1->id,
            'grading_scale_id' => $this->scaleAlto->id,
            'final_average'    => 4.0,
            'final_status'     => 'APPROVED',
            'ranking_position' => 1,
            'failed_subjects'  => 0,
            'is_promoted'      => true,
        ]);

        // Calificar disciplina muy baja (1.0 - Bajo)
        $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 1.0,
            ])->assertStatus(200);

        // Los resultados académicos deben permanecer exactamente iguales
        $finalResultFresh = $finalResult->fresh();
        $this->assertEquals(4.0, (float) $finalResultFresh->final_average);
        $this->assertEquals(0, $finalResultFresh->failed_subjects);
        $this->assertEquals(1, $finalResultFresh->ranking_position);
        $this->assertTrue($finalResultFresh->is_promoted);
        $this->assertEquals('APPROVED', $finalResultFresh->final_status);

        // No debe haberse creado ningún FinalSubjectResult extra
        $this->assertEquals(1, FinalSubjectResult::where('enrollment_id', $this->enrollmentA1->id)->count());
    }

    /**
     * TEST 12: Se mantiene la unicidad por matrícula a nivel de base de datos.
     */
    public function test_12_unique_constraint_prevents_duplicate_records_for_enrollment(): void
    {
        DisciplineResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $this->enrollmentA1->id,
            'teacher_id'     => $this->teacherDirectorA1->id,
            'score'          => 4.0,
        ]);

        $this->expectException(QueryException::class);

        // Intento directo de duplicar fila
        DisciplineResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $this->enrollmentA1->id,
            'teacher_id'     => $this->teacherDirectorA2->id,
            'score'          => 3.0,
        ]);
    }

    /**
     * TEST 13: Un año académico cerrado (CLOSED) bloquea la modificación de disciplina con 422.
     */
    public function test_13_closed_academic_year_blocks_discipline_modification(): void
    {
        // Se cierra el año académico
        $this->academicYearA->update([
            'status' => 'CLOSED',
        ]);

        $response = $this->actingAs($this->userDirectorA1)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.5,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['academic_year']);
    }

    /**
     * TEST 14: Un usuario con rol ADMINISTRADOR sin perfil docente ni director recibe 403 Forbidden.
     */
    public function test_14_admin_user_without_teacher_profile_receives_forbidden(): void
    {
        $userAdmin = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Admin',
            'last_name'      => 'General',
            'email'          => 'admin.general@ieti.edu.co',
            'username'       => 'admin.general',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $userAdmin->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        // Intento de guardado / modificación
        $responseWrite = $this->actingAs($userAdmin)
            ->putJson("/api/enrollments/{$this->enrollmentA1->id}/discipline", [
                'score' => 4.0,
            ]);
        $responseWrite->assertStatus(403);

        // Intento de consulta
        $responseRead = $this->actingAs($userAdmin)
            ->getJson("/api/enrollments/{$this->enrollmentA1->id}/discipline");
        $responseRead->assertStatus(403);
    }

    /**
     * TEST 15: Falta de sistema de evaluación en el año académico rechaza la operación con 422 (VAL-01).
     */
    public function test_15_missing_grading_system_rejects_discipline_with_422(): void
    {
        $service = app(\App\Services\DisciplineService::class);

        // Simular un año académico que carece de sistema de evaluación asignado
        $enrollment = clone $this->enrollmentA1;
        $academicYearWithoutGrading = clone $this->academicYearA;
        $academicYearWithoutGrading->setRelation('gradingSystem', null);
        $enrollment->setRelation('academicYear', $academicYearWithoutGrading);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        try {
            $service->saveForEnrollment($enrollment, 4.0, $this->teacherDirectorA1);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('grading_system', $e->errors());
            $this->assertEquals(
                'No hay un sistema de calificación configurado para el año académico de la matrícula.',
                $e->errors()['grading_system'][0]
            );
            throw $e;
        }
    }
}
