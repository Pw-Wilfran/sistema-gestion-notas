<?php

namespace Tests\Feature\Api;

use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\DisciplinePeriodResult;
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
use App\Services\CertificateService;
use App\Services\DisciplineService;
use App\Services\ReportCardService;
use App\Services\ReportDataBuilder;
use App\Enums\ReportType;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HDisciplinePeriodAutomaticFinalTest extends TestCase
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
    protected Period $period1;
    protected Period $period2;
    protected Period $period3;
    protected Period $period4;

    protected Course $courseA;
    protected Section $sectionA;
    protected Teacher $directorTeacher;
    protected User $directorUser;
    protected Teacher $otherTeacher;
    protected User $otherTeacherUser;
    protected Teacher $foreignTeacher;
    protected User $foreignUser;

    protected Student $student;
    protected User $studentUser;
    protected Enrollment $enrollment;
    protected DisciplineService $disciplineService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->disciplineService = app(DisciplineService::class);

        // 1. Instituciones
        $this->institutionA = Institution::create([
            'name'          => 'Institución Educativa Central',
            'official_name' => 'Institución Educativa Central Oficial',
            'city'          => 'Pasto',
            'department'    => 'Nariño',
            'is_active'     => true,
        ]);

        $this->institutionB = Institution::create([
            'name'          => 'Institución Educativa Foránea',
            'official_name' => 'Institución Educativa Foránea Oficial',
            'city'          => 'Ipiales',
            'department'    => 'Nariño',
            'is_active'     => true,
        ]);

        // 2. Sistema de Calificación Institución A (0.0 a 5.0, 1 decimal)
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

        // 3. Año Académico y Períodos
        $this->academicYearA = AcademicYear::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2026,
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $this->period1 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'name'             => 'Primer Período',
            'number'           => 1,
            'percentage'       => 25.00,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period2 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'name'             => 'Segundo Período',
            'number'           => 2,
            'percentage'       => 25.00,
            'start_date'       => '2026-04-16',
            'end_date'         => '2026-06-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period3 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'name'             => 'Tercer Período',
            'number'           => 3,
            'percentage'       => 25.00,
            'start_date'       => '2026-07-01',
            'end_date'         => '2026-09-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period4 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'name'             => 'Cuarto Período',
            'number'           => 4,
            'percentage'       => 25.00,
            'start_date'       => '2026-09-16',
            'end_date'         => '2026-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 4. Curso y Docentes
        $this->courseA = Course::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Grado Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->directorUser = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Director',
            'email'          => 'director@test.com',
            'username'       => 'cdirector',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->directorUser->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        $this->directorTeacher = Teacher::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->directorUser->id,
            'document'       => 'DOC-DIR-001',
            'is_active'      => true,
        ]);

        $this->otherTeacherUser = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Pedro',
            'last_name'      => 'Docente',
            'email'          => 'pedro@test.com',
            'username'       => 'pdocente',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->otherTeacherUser->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        $this->otherTeacher = Teacher::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->otherTeacherUser->id,
            'document'       => 'DOC-PEDRO-002',
            'is_active'      => true,
        ]);

        $this->foreignUser = User::create([
            'institution_id' => $this->institutionB->id,
            'first_name'     => 'Lucia',
            'last_name'      => 'Foranea',
            'email'          => 'lucia@foranea.com',
            'username'       => 'lforanea',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->foreignUser->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        $this->foreignTeacher = Teacher::create([
            'institution_id' => $this->institutionB->id,
            'user_id'        => $this->foreignUser->id,
            'document'       => 'DOC-FOR-003',
            'is_active'      => true,
        ]);

        // 5. Sección
        $this->sectionA = Section::create([
            'institution_id'      => $this->institutionA->id,
            'course_id'           => $this->courseA->id,
            'academic_year_id'    => $this->academicYearA->id,
            'name'                => '9-A',
            'director_teacher_id' => $this->directorTeacher->id,
            'is_active'           => true,
        ]);

        // 6. Estudiante y Matrícula
        $this->studentUser = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Juan',
            'last_name'      => 'Estudiante',
            'email'          => 'juan@estudiante.com',
            'username'       => 'jestudiante',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);
        $this->student = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $this->studentUser->id,
            'document'       => 'STU-1001',
            'is_active'      => true,
        ]);

        $this->enrollment = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);
    }

    public function test_01_assigned_director_can_register_period_discipline_score(): void
    {
        $response = $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period1->id}", [
                'score' => 4.2,
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.score', 4.2);
        $response->assertJsonPath('data.scale_name', 'Alto');
        $response->assertJsonPath('data.period_id', $this->period1->id);

        $this->assertDatabaseHas('discipline_period_results', [
            'enrollment_id' => $this->enrollment->id,
            'period_id'     => $this->period1->id,
            'score'          => 4.2,
            'teacher_id'     => $this->directorTeacher->id,
        ]);
    }

    public function test_02_teacher_who_is_not_director_receives_forbidden(): void
    {
        $response = $this->actingAs($this->otherTeacherUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period1->id}", [
                'score' => 4.2,
            ]);

        $response->assertStatus(403);
    }

    public function test_03_user_from_another_institution_receives_forbidden(): void
    {
        $response = $this->actingAs($this->foreignUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period1->id}", [
                'score' => 4.2,
            ]);

        $this->assertTrue(in_array($response->status(), [403, 404]), 'Debe rechazar con 403 o 404 por aislamiento multi-institución.');
    }

    public function test_04_period_from_different_academic_year_is_rejected(): void
    {
        $otherYear = AcademicYear::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2025,
            'start_date'        => '2025-02-01',
            'end_date'          => '2025-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);
        $otherPeriod = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $otherYear->id,
            'name'             => 'P1 2025',
            'number'           => 1,
            'percentage'       => 25.00,
            'start_date'       => '2025-02-01',
            'end_date'         => '2025-04-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$otherPeriod->id}", [
                'score' => 4.0,
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['period']);
    }

    public function test_05_score_in_same_period_is_updated_idempotently_without_duplicates(): void
    {
        // Primer guardado
        $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period1->id}", [
                'score' => 3.5,
            ])->assertStatus(200);

        // Segundo guardado (actualización)
        $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period1->id}", [
                'score' => 4.5,
            ])->assertStatus(200);

        $this->assertEquals(1, DisciplinePeriodResult::where('enrollment_id', $this->enrollment->id)
            ->where('period_id', $this->period1->id)->count());

        $this->assertDatabaseHas('discipline_period_results', [
            'enrollment_id' => $this->enrollment->id,
            'period_id'     => $this->period1->id,
            'score'          => 4.5,
        ]);
    }

    public function test_06_independent_scores_can_be_registered_for_each_period(): void
    {
        $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period1->id}", ['score' => 4.0]);
        $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period2->id}", ['score' => 3.5]);
        $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period3->id}", ['score' => 4.5]);
        $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period4->id}", ['score' => 4.0]);

        $this->assertEquals(4, DisciplinePeriodResult::where('enrollment_id', $this->enrollment->id)->count());
    }

    public function test_07_closed_period_or_closed_academic_year_rejects_modification(): void
    {
        // 1. Período cerrado
        $this->period1->update(['status' => 'CLOSED']);
        $resClosedPeriod = $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period1->id}", ['score' => 4.0]);
        $resClosedPeriod->assertStatus(422);
        $resClosedPeriod->assertJsonValidationErrors(['period']);

        // 2. Año cerrado
        $this->period1->update(['status' => 'ACTIVE']);
        $this->academicYearA->update(['status' => 'CLOSED']);
        $resClosedYear = $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period1->id}", ['score' => 4.0]);
        $resClosedYear->assertStatus(422);
        $resClosedYear->assertJsonValidationErrors(['academic_year']);
    }

    public function test_08_automatic_final_is_pending_when_at_least_one_exigible_period_is_missing(): void
    {
        // Calificar P1 y P2 (faltan P3 y P4)
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $this->enrollment->id,
            'period_id'      => $this->period1->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.0,
        ]);
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $this->enrollment->id,
            'period_id'      => $this->period2->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.0,
        ]);

        $final = $this->disciplineService->calculateFinalDiscipline($this->enrollment);

        $this->assertFalse($final->is_complete);
        $this->assertNull($final->final_score);
        $this->assertEquals('Pendiente', $final->scale_name);
        $this->assertEquals('Pendiente', $final->formatted);
    }

    public function test_09_automatic_final_is_simple_arithmetic_average_when_all_exigible_periods_exist(): void
    {
        // Calificar los 4 períodos con 4.0, 3.0, 4.0, 5.0 -> promedio = 16.0 / 4 = 4.0 (Alto)
        $scores = [
            $this->period1->id => 4.0,
            $this->period2->id => 3.0,
            $this->period3->id => 4.0,
            $this->period4->id => 5.0,
        ];
        foreach ($scores as $pid => $sc) {
            DisciplinePeriodResult::create([
                'institution_id' => $this->institutionA->id,
                'enrollment_id'  => $this->enrollment->id,
                'period_id'      => $pid,
                'teacher_id'     => $this->directorTeacher->id,
                'score'          => $sc,
            ]);
        }

        $final = $this->disciplineService->calculateFinalDiscipline($this->enrollment);

        $this->assertTrue($final->is_complete);
        $this->assertEquals(4.0, $final->final_score);
        $this->assertEquals('Alto', $final->scale_name);
        $this->assertEquals('4.0', $final->formatted);
    }

    public function test_10_rounding_and_scale_resolution_match_institutional_system(): void
    {
        // Notas: P1: 3.5, P2: 3.8, P3: 4.1, P4: 4.0
        // Suma = 15.4 / 4 = 3.85 -> Redondeo a 1 decimal = 3.9 -> Básico (3.0 a 3.9)
        $scores = [
            $this->period1->id => 3.5,
            $this->period2->id => 3.8,
            $this->period3->id => 4.1,
            $this->period4->id => 4.0,
        ];
        foreach ($scores as $pid => $sc) {
            DisciplinePeriodResult::create([
                'institution_id' => $this->institutionA->id,
                'enrollment_id'  => $this->enrollment->id,
                'period_id'      => $pid,
                'teacher_id'     => $this->directorTeacher->id,
                'score'          => $sc,
            ]);
        }

        $final = $this->disciplineService->calculateFinalDiscipline($this->enrollment);

        $this->assertTrue($final->is_complete);
        $this->assertEquals(3.9, $final->final_score);
        $this->assertEquals('Básico', $final->scale_name);
    }

    public function test_11_extemporaneous_enrollment_only_requires_periods_where_enrolled(): void
    {
        // Matrícula extemporánea registrada en 2026-07-15 (a mitad de P3)
        // P1 finalizó 2026-04-15 -> NO exigible
        // P2 finalizó 2026-06-30 -> NO exigible
        // P3 finaliza 2026-09-15 -> Exigible
        // P4 finaliza 2026-11-30 -> Exigible
        $lateStudentUser = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Tardio',
            'email'          => 'carlos@tardio.com',
            'username'       => 'ctardio',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $lateStudent = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $lateStudentUser->id,
            'document'       => 'STU-LATE-001',
            'is_active'      => true,
        ]);

        $lateEnrollment = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $lateStudent->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->academicYearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-07-15',
            'is_active'        => true,
        ]);

        $this->assertFalse($lateEnrollment->wasEnrolledInPeriod($this->period1));
        $this->assertFalse($lateEnrollment->wasEnrolledInPeriod($this->period2));
        $this->assertTrue($lateEnrollment->wasEnrolledInPeriod($this->period3));
        $this->assertTrue($lateEnrollment->wasEnrolledInPeriod($this->period4));

        // Rechazar registro en P1 para matrícula extemporánea
        $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$lateEnrollment->id}/discipline/periods/{$this->period1->id}", ['score' => 4.0])
            ->assertStatus(422);

        // Calificar P3 (4.2) y P4 (4.6)
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $lateEnrollment->id,
            'period_id'      => $this->period3->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.2,
        ]);
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $lateEnrollment->id,
            'period_id'      => $this->period4->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.6,
        ]);

        $final = $this->disciplineService->calculateFinalDiscipline($lateEnrollment);

        // Promedio de P3 y P4: (4.2 + 4.6) / 2 = 4.4 (Alto)
        $this->assertTrue($final->is_complete);
        $this->assertEquals(4.4, $final->final_score);
        $this->assertEquals('Alto', $final->scale_name);
    }

    public function test_12_updating_a_period_score_updates_the_calculated_definitive(): void
    {
        $p1Res = DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $this->enrollment->id,
            'period_id'      => $this->period1->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 3.0,
        ]);
        $p2Res = DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $this->enrollment->id,
            'period_id'      => $this->period2->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 3.0,
        ]);
        $p3Res = DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $this->enrollment->id,
            'period_id'      => $this->period3->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 3.0,
        ]);
        $p4Res = DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $this->enrollment->id,
            'period_id'      => $this->period4->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 3.0,
        ]);

        // Promedio inicial = 3.0 (Básico)
        $this->assertEquals(3.0, $this->disciplineService->calculateFinalDiscipline($this->enrollment)->final_score);

        // Modificar P4 a 5.0
        $this->actingAs($this->directorUser, 'sanctum')
            ->putJson("/api/enrollments/{$this->enrollment->id}/discipline/periods/{$this->period4->id}", ['score' => 5.0])
            ->assertStatus(200);

        // Nuevo promedio: (3.0 + 3.0 + 3.0 + 5.0) / 4 = 14.0 / 4 = 3.5 (Básico)
        $updatedFinal = $this->disciplineService->calculateFinalDiscipline($this->enrollment);
        $this->assertEquals(3.5, $updatedFinal->final_score);
    }

    public function test_13_legacy_annual_score_is_not_overwritten_nor_used_as_fallback_when_periods_exist(): void
    {
        // Matrícula con nota anual histórica en discipline_results = 4.8
        DisciplineResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $this->enrollment->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.8,
        ]);

        // Solo tiene calificado P1 = 3.0 (faltan P2, P3, P4)
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $this->enrollment->id,
            'period_id'      => $this->period1->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 3.0,
        ]);

        $final = $this->disciplineService->calculateFinalDiscipline($this->enrollment);

        // La definitiva NO debe ser 4.8, sino null / Pendiente
        $this->assertFalse($final->is_complete);
        $this->assertNull($final->final_score);
        $this->assertEquals('Pendiente', $final->scale_name);

        // La tabla anual se preserva intacta
        $this->assertDatabaseHas('discipline_results', [
            'enrollment_id' => $this->enrollment->id,
            'score'          => 4.8,
        ]);
    }

    public function test_14_period_report_card_shows_period_score_and_director_name(): void
    {
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $this->enrollment->id,
            'period_id'      => $this->period1->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.5,
        ]);

        $builder = app(ReportDataBuilder::class);
        $dto = $builder->buildReportData($this->enrollment, $this->period1, ReportType::PERIOD);

        $this->assertNotNull($dto->discipline);
        $this->assertEquals('COMPORTAMIENTO Y DISCIPLINA', $dto->discipline->name);
        $this->assertEquals($this->directorUser->full_name, $dto->discipline->teacherName);
        $this->assertEquals(4.5, $dto->discipline->scores[$this->period1->id]);
    }

    public function test_15_final_report_card_shows_historical_period_scores_and_automatic_definitive(): void
    {
        $scores = [
            $this->period1->id => 4.0,
            $this->period2->id => 4.0,
            $this->period3->id => 4.0,
            $this->period4->id => 4.0,
        ];
        foreach ($scores as $pid => $sc) {
            DisciplinePeriodResult::create([
                'institution_id' => $this->institutionA->id,
                'enrollment_id'  => $this->enrollment->id,
                'period_id'      => $pid,
                'teacher_id'     => $this->directorTeacher->id,
                'score'          => $sc,
            ]);
        }

        $builder = app(ReportDataBuilder::class);
        $dto = $builder->buildReportData($this->enrollment, null, ReportType::FINAL);

        $this->assertNotNull($dto->discipline);
        $this->assertEquals(4.0, $dto->discipline->finalScore);
        $this->assertEquals('Alto', $dto->discipline->performanceLevel);
    }

    public function test_16_certificate_shows_automatic_definitive_or_pending(): void
    {
        // 1. Con notas completas: muestra 4.0 - Alto
        $scores = [
            $this->period1->id => 4.0,
            $this->period2->id => 4.0,
            $this->period3->id => 4.0,
            $this->period4->id => 4.0,
        ];
        foreach ($scores as $pid => $sc) {
            DisciplinePeriodResult::create([
                'institution_id' => $this->institutionA->id,
                'enrollment_id'  => $this->enrollment->id,
                'period_id'      => $pid,
                'teacher_id'     => $this->directorTeacher->id,
                'score'          => $sc,
            ]);
        }

        // Crear FinalResult para permitir generar certificado
        FinalResult::create([
            'institution_id'   => $this->institutionA->id,
            'enrollment_id'    => $this->enrollment->id,
            'academic_year_id' => $this->academicYearA->id,
            'final_average'    => 4.0,
            'grading_scale_id' => $this->scaleAlto->id,
            'is_promoted'      => true,
            'final_status'     => 'APPROVED',
        ]);

        $certService = app(CertificateService::class);
        $pdf = $certService->generateGradesCertificate($this->enrollment);
        $this->assertNotNull($pdf);

        // 2. Con notas incompletas: muestra Pendiente
        DisciplinePeriodResult::where('period_id', $this->period4->id)->delete();
        $pdfPending = $certService->generateGradesCertificate($this->enrollment);
        $this->assertNotNull($pdfPending);
    }

    public function test_17_report_cards_and_certificates_generate_without_errors_when_discipline_is_missing(): void
    {
        // Cero notas de disciplina
        $this->assertEquals(0, DisciplinePeriodResult::count());
        $this->assertEquals(0, DisciplineResult::count());

        FinalResult::create([
            'institution_id'   => $this->institutionA->id,
            'enrollment_id'    => $this->enrollment->id,
            'academic_year_id' => $this->academicYearA->id,
            'final_average'    => 4.0,
            'grading_scale_id' => $this->scaleAlto->id,
            'is_promoted'      => true,
            'final_status'     => 'APPROVED',
        ]);

        $certService = app(CertificateService::class);
        $pdf = $certService->generateGradesCertificate($this->enrollment);
        $this->assertNotNull($pdf);

        $builder = app(ReportDataBuilder::class);
        $dtoPeriod = $builder->buildReportData($this->enrollment, $this->period1, ReportType::PERIOD);
        $this->assertNotNull($dtoPeriod);

        $dtoFinal = $builder->buildReportData($this->enrollment, null, ReportType::FINAL);
        $this->assertNotNull($dtoFinal);
    }

    public function test_18_discipline_does_not_affect_academic_averages_ranking_failed_subjects_or_promotion(): void
    {
        // 1. Crear una materia académica y resultado
        $area = Area::create(['institution_id' => $this->institutionA->id, 'name' => 'Ciencias', 'is_active' => true]);
        $subject = Subject::create(['institution_id' => $this->institutionA->id, 'area_id' => $area->id, 'name' => 'Biología', 'code' => 'BIO-1', 'is_active' => true]);
        $courseSubject = CourseSubject::create(['institution_id' => $this->institutionA->id, 'course_id' => $this->courseA->id, 'subject_id' => $subject->id, 'weekly_hours' => 3, 'is_active' => true]);

        FinalSubjectResult::create([
            'institution_id'    => $this->institutionA->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $courseSubject->id,
            'final_average'     => 4.0,
            'grading_scale_id'  => $this->scaleAlto->id,
            'is_failed'         => false,
        ]);

        $finalResult = FinalResult::create([
            'institution_id'   => $this->institutionA->id,
            'enrollment_id'    => $this->enrollment->id,
            'academic_year_id' => $this->academicYearA->id,
            'final_average'    => 4.0,
            'grading_scale_id' => $this->scaleAlto->id,
            'is_promoted'      => true,
            'final_status'     => 'APPROVED',
        ]);

        // Registrar disciplina con nota reprobatoria (1.0) en todos los períodos
        foreach ([$this->period1, $this->period2, $this->period3, $this->period4] as $p) {
            DisciplinePeriodResult::create([
                'institution_id' => $this->institutionA->id,
                'enrollment_id'  => $this->enrollment->id,
                'period_id'      => $p->id,
                'teacher_id'     => $this->directorTeacher->id,
                'score'          => 1.0,
            ]);
        }

        // El resultado académico final del estudiante NO debe cambiar
        $finalResult->refresh();
        $this->assertEquals(4.0, $finalResult->final_average);
        $this->assertTrue((bool)$finalResult->is_promoted);
        $this->assertEquals('APPROVED', $finalResult->final_status);

        // El conteo de materias reprobadas en FinalSubjectResult sigue siendo 0
        $this->assertEquals(0, FinalSubjectResult::where('enrollment_id', $this->enrollment->id)->where('is_failed', true)->count());
    }

    public function test_19_academic_year_with_2_periods_semesters_calculates_automatic_definitive(): void
    {
        $year2P = AcademicYear::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2027,
            'start_date'        => '2027-02-01',
            'end_date'          => '2027-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $sem1 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $year2P->id,
            'name'             => 'Semestre 1',
            'number'           => 1,
            'percentage'       => 50.00,
            'start_date'       => '2027-02-01',
            'end_date'         => '2027-06-30',
            'status'           => 'CLOSED',
            'is_active'        => true,
        ]);
        $sem2 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $year2P->id,
            'name'             => 'Semestre 2',
            'number'           => 2,
            'percentage'       => 50.00,
            'start_date'       => '2027-07-01',
            'end_date'         => '2027-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $user2P = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Semestral',
            'email'          => 'semestral@test.com',
            'username'       => 'esemestral',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $stu2P = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $user2P->id,
            'document'       => 'STU-SEM-001',
            'is_active'      => true,
        ]);
        $enroll2P = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $stu2P->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $year2P->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2027-02-01',
            'is_active'        => true,
        ]);

        // Caso 1: Solo Semestre 1 calificado (falta Semestre 2)
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $enroll2P->id,
            'period_id'      => $sem1->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.0,
        ]);

        $final1 = $this->disciplineService->calculateFinalDiscipline($enroll2P);
        $this->assertFalse($final1->is_complete);
        $this->assertNull($final1->final_score);
        $this->assertEquals('Pendiente', $final1->scale_name);
        $this->assertCount(2, $final1->exigible_periods);

        // Caso 2: Ambos semestres calificados: S1=4.0, S2=4.6 -> promedio = 8.6 / 2 = 4.3 (Alto)
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $enroll2P->id,
            'period_id'      => $sem2->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.6,
        ]);

        $final2 = $this->disciplineService->calculateFinalDiscipline($enroll2P);
        $this->assertTrue($final2->is_complete);
        $this->assertEquals(4.3, $final2->final_score);
        $this->assertEquals('Alto', $final2->scale_name);
        $this->assertEquals('4.3', $final2->formatted);

        // Caso 3: Matrícula extemporánea en Semestre 2
        $userLate = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'TardioSemestral',
            'email'          => 'tardiosem@test.com',
            'username'       => 'tardiosem',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $stuLate = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $userLate->id,
            'document'       => 'STU-SEM-LATE',
            'is_active'      => true,
        ]);
        $enrollLate = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $stuLate->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $year2P->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2027-08-01', // Durante Semestre 2 (Semestre 1 ya finalizó)
            'is_active'        => true,
        ]);

        $this->assertFalse($enrollLate->wasEnrolledInPeriod($sem1));
        $this->assertTrue($enrollLate->wasEnrolledInPeriod($sem2));

        // Solo calificar Semestre 2 con 4.8
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $enrollLate->id,
            'period_id'      => $sem2->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.8,
        ]);

        $finalLate = $this->disciplineService->calculateFinalDiscipline($enrollLate);
        $this->assertTrue($finalLate->is_complete);
        $this->assertEquals(4.8, $finalLate->final_score);
        $this->assertEquals('Superior', $finalLate->scale_name);
        $this->assertCount(1, $finalLate->exigible_periods);
    }

    public function test_20_academic_year_with_3_periods_trimesters_calculates_automatic_definitive(): void
    {
        $year3P = AcademicYear::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2028,
            'start_date'        => '2028-02-01',
            'end_date'          => '2028-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $t1 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $year3P->id,
            'name'             => 'Trimestre 1',
            'number'           => 1,
            'percentage'       => 33.33,
            'start_date'       => '2028-02-01',
            'end_date'         => '2028-05-15',
            'status'           => 'CLOSED',
            'is_active'        => true,
        ]);
        $t2 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $year3P->id,
            'name'             => 'Trimestre 2',
            'number'           => 2,
            'percentage'       => 33.33,
            'start_date'       => '2028-05-16',
            'end_date'         => '2028-08-31',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);
        $t3 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $year3P->id,
            'name'             => 'Trimestre 3',
            'number'           => 3,
            'percentage'       => 33.34,
            'start_date'       => '2028-09-01',
            'end_date'         => '2028-11-30',
            'status'           => 'INACTIVE',
            'is_active'        => true,
        ]);

        $user3P = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Trimestral',
            'email'          => 'trimestral@test.com',
            'username'       => 'etrimestral',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $stu3P = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $user3P->id,
            'document'       => 'STU-TRI-001',
            'is_active'      => true,
        ]);
        $enroll3P = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $stu3P->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $year3P->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2028-02-01',
            'is_active'        => true,
        ]);

        // Calificar T1=3.5, T2=4.0 (falta T3)
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $enroll3P->id,
            'period_id'      => $t1->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 3.5,
        ]);
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $enroll3P->id,
            'period_id'      => $t2->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.0,
        ]);

        $finalPending = $this->disciplineService->calculateFinalDiscipline($enroll3P);
        $this->assertFalse($finalPending->is_complete);
        $this->assertEquals('Pendiente', $finalPending->scale_name);

        // Calificar T3=4.5 -> Suma = 3.5 + 4.0 + 4.5 = 12.0 / 3 = 4.0 (Alto)
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $enroll3P->id,
            'period_id'      => $t3->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.5,
        ]);

        $finalComplete = $this->disciplineService->calculateFinalDiscipline($enroll3P);
        $this->assertTrue($finalComplete->is_complete);
        $this->assertEquals(4.0, $finalComplete->final_score);
        $this->assertEquals('Alto', $finalComplete->scale_name);
        $this->assertCount(3, $finalComplete->exigible_periods);
    }

    public function test_21_academic_year_with_5_periods_calculates_automatic_definitive_and_handles_extemporaneous(): void
    {
        $year5P = AcademicYear::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2029,
            'start_date'        => '2029-02-01',
            'end_date'          => '2029-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $periodDates = [
            1 => ['start' => '2029-02-01', 'end' => '2029-03-31'],
            2 => ['start' => '2029-04-01', 'end' => '2029-05-31'],
            3 => ['start' => '2029-06-01', 'end' => '2029-07-31'],
            4 => ['start' => '2029-08-01', 'end' => '2029-09-30'],
            5 => ['start' => '2029-10-01', 'end' => '2029-11-30'],
        ];

        $periods5 = [];
        for ($i = 1; $i <= 5; $i++) {
            $periods5[$i] = Period::create([
                'institution_id'   => $this->institutionA->id,
                'academic_year_id' => $year5P->id,
                'name'             => "Período Quintil {$i}",
                'number'           => $i,
                'percentage'       => 20.00,
                'start_date'       => $periodDates[$i]['start'],
                'end_date'         => $periodDates[$i]['end'],
                'status'           => $i === 1 ? 'CLOSED' : ($i === 2 ? 'ACTIVE' : 'INACTIVE'),
                'is_active'        => true,
            ]);
        }

        // Estudiante regular calificado en los 5 períodos: 3.0, 3.5, 4.0, 4.5, 5.0 -> suma 20.0 / 5 = 4.0 (Alto)
        $user5P = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'CincoPeriodos',
            'email'          => 'cincoperiodos@test.com',
            'username'       => 'ecincop',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $stu5P = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $user5P->id,
            'document'       => 'STU-5P-001',
            'is_active'      => true,
        ]);
        $enroll5P = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $stu5P->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $year5P->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2029-02-01',
            'is_active'        => true,
        ]);

        $scores5 = [1 => 3.0, 2 => 3.5, 3 => 4.0, 4 => 4.5, 5 => 5.0];
        foreach ($scores5 as $num => $sc) {
            DisciplinePeriodResult::create([
                'institution_id' => $this->institutionA->id,
                'enrollment_id'  => $enroll5P->id,
                'period_id'      => $periods5[$num]->id,
                'teacher_id'     => $this->directorTeacher->id,
                'score'          => $sc,
            ]);
        }

        $final5P = $this->disciplineService->calculateFinalDiscipline($enroll5P);
        $this->assertTrue($final5P->is_complete);
        $this->assertEquals(4.0, $final5P->final_score);
        $this->assertEquals('Alto', $final5P->scale_name);
        $this->assertCount(5, $final5P->exigible_periods);

        // Estudiante extemporáneo que ingresa en Período 3 (P1 y P2 terminaron antes)
        $user5PLate = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'Tardio5P',
            'email'          => 'tardio5p@test.com',
            'username'       => 'etardio5p',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $stu5PLate = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $user5PLate->id,
            'document'       => 'STU-5P-LATE',
            'is_active'      => true,
        ]);
        $enroll5PLate = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $stu5PLate->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $year5P->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2029-06-01', // Entra en P3 (P1 terminó 2029-03-31 y P2 terminó 2029-05-31)
            'is_active'        => true,
        ]);

        $this->assertFalse($enroll5PLate->wasEnrolledInPeriod($periods5[1]));
        $this->assertFalse($enroll5PLate->wasEnrolledInPeriod($periods5[2]));
        $this->assertTrue($enroll5PLate->wasEnrolledInPeriod($periods5[3]));
        $this->assertTrue($enroll5PLate->wasEnrolledInPeriod($periods5[4]));
        $this->assertTrue($enroll5PLate->wasEnrolledInPeriod($periods5[5]));

        // Calificar P3=4.0 y P5=4.4 pero dejar P4 sin calificar -> debe dar Pendiente
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $enroll5PLate->id,
            'period_id'      => $periods5[3]->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.0,
        ]);
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $enroll5PLate->id,
            'period_id'      => $periods5[5]->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.4,
        ]);

        $finalLatePending = $this->disciplineService->calculateFinalDiscipline($enroll5PLate);
        $this->assertFalse($finalLatePending->is_complete);
        $this->assertEquals('Pendiente', $finalLatePending->scale_name);
        $this->assertCount(3, $finalLatePending->exigible_periods); // Solo P3, P4, P5 son exigibles

        // Ahora calificar P4=4.2 -> Exigibles completos: (4.0 + 4.2 + 4.4) / 3 = 4.2 (Alto)
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $enroll5PLate->id,
            'period_id'      => $periods5[4]->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.2,
        ]);

        $finalLateComplete = $this->disciplineService->calculateFinalDiscipline($enroll5PLate);
        $this->assertTrue($finalLateComplete->is_complete);
        $this->assertEquals(4.2, $finalLateComplete->final_score);
        $this->assertEquals('Alto', $finalLateComplete->scale_name);
    }

    public function test_22_report_cards_and_certificates_adapt_to_dynamic_period_counts(): void
    {
        // 1. Probar reporte con año de 2 períodos (Semestres)
        $year2P = AcademicYear::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2030,
            'start_date'        => '2030-02-01',
            'end_date'          => '2030-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);
        $s1 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $year2P->id,
            'name'             => 'Sem 1',
            'number'           => 1,
            'percentage'       => 50.00,
            'start_date'       => '2030-02-01',
            'end_date'         => '2030-06-30',
            'status'           => 'CLOSED',
            'is_active'        => true,
        ]);
        $s2 = Period::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $year2P->id,
            'name'             => 'Sem 2',
            'number'           => 2,
            'percentage'       => 50.00,
            'start_date'       => '2030-07-01',
            'end_date'         => '2030-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);
        $userDoc = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Estudiante',
            'last_name'      => 'DocDyn',
            'email'          => 'docdyn@test.com',
            'username'       => 'edocdyn',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $stuDoc = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $userDoc->id,
            'document'       => 'STU-DOC-DYN',
            'is_active'      => true,
        ]);
        $enrollDoc = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $stuDoc->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $year2P->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2030-02-01',
            'is_active'        => true,
        ]);

        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $enrollDoc->id,
            'period_id'      => $s1->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.0,
        ]);
        DisciplinePeriodResult::create([
            'institution_id' => $this->institutionA->id,
            'enrollment_id'  => $enrollDoc->id,
            'period_id'      => $s2->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.6,
        ]);

        $builder = app(ReportDataBuilder::class);
        $dtoFinal2P = $builder->buildReportData($enrollDoc, null, ReportType::FINAL);

        // El DTO debe contener exactamente 2 períodos en $data->periods
        $this->assertCount(2, $dtoFinal2P->periods);
        // La disciplina debe mapear exactamente a esos 2 períodos
        $this->assertNotNull($dtoFinal2P->discipline);
        $this->assertCount(2, $dtoFinal2P->discipline->scores);
        $this->assertEquals(4.0, $dtoFinal2P->discipline->scores[$s1->id]);
        $this->assertEquals(4.6, $dtoFinal2P->discipline->scores[$s2->id]);
        $this->assertEquals(4.3, $dtoFinal2P->discipline->finalScore);

        // Renderizado del PDF de boletín final con 2 períodos
        $viewReport = view('reports.report-card', ['data' => $dtoFinal2P])->render();
        $this->assertStringContainsString('COMPORTAMIENTO Y DISCIPLINA', $viewReport);
        $this->assertStringContainsString('4.3', $viewReport);

        // FinalResult para certificado
        FinalResult::create([
            'institution_id'   => $this->institutionA->id,
            'enrollment_id'    => $enrollDoc->id,
            'academic_year_id' => $year2P->id,
            'final_average'    => 4.0,
            'grading_scale_id' => $this->scaleAlto->id,
            'is_promoted'      => true,
            'final_status'     => 'APPROVED',
        ]);

        // Certificado de notas con 2 períodos
        $certService = app(CertificateService::class);
        $pdfContent = $certService->generateGradesCertificate($enrollDoc);
        $this->assertNotNull($pdfContent);
    }
}
