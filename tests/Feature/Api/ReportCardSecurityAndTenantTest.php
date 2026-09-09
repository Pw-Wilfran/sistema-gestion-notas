<?php

namespace Tests\Feature\Api;

use App\Enums\ReportType;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Guardian;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\ReportCard;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ReportCardService;
use App\Services\ReportDataBuilder;
use App\Services\StudentSummaryService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportCardSecurityAndTenantTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $instA;
    protected Institution $instB;
    protected User $adminA;
    protected User $adminB;
    protected User $teacherUserA1;
    protected User $teacherUserA2;
    protected Teacher $teacherA1;
    protected Teacher $teacherA2;
    protected User $studentUserA;
    protected Student $studentA;
    protected User $guardianUserA;
    protected Guardian $guardianA;
    protected AcademicYear $yearA;
    protected Period $periodA1;
    protected Period $periodA2;
    protected Course $courseA6;
    protected Course $courseA7;
    protected Section $sectionA;
    protected Enrollment $enrollmentA;
    protected Subject $subjectA1;
    protected CourseSubject $courseSubjectA1;
    protected AcademicAssignment $assignmentA1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');

        $roleAdmin = Role::where('name', 'ADMINISTRADOR')->first();
        $roleTeacher = Role::where('name', 'DOCENTE')->first();
        $roleStudent = Role::where('name', 'ESTUDIANTE')->first();
        $roleGuardian = Role::where('name', 'ACUDIENTE')->first();

        // 1. Institution A Setup
        $this->instA = Institution::factory()->create([
            'name' => 'Colegio Alfa',
            'city' => 'Bogota',
            'district' => 'Usaquen',
            'address' => 'Calle 100 # 10-20',
            'nit' => '900111222-1',
            'dane_code' => '111001',
            'icfes_code' => '123456',
            'phone' => '3001112233',
            'rector_name' => 'Rector Alfa',
        ]);

        $this->adminA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->adminA->roles()->attach($roleAdmin->id);

        $this->teacherUserA1 = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserA1->roles()->attach($roleTeacher->id);
        $this->teacherA1 = Teacher::factory()->create(['institution_id' => $this->instA->id, 'user_id' => $this->teacherUserA1->id]);

        $this->teacherUserA2 = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserA2->roles()->attach($roleTeacher->id);
        $this->teacherA2 = Teacher::factory()->create(['institution_id' => $this->instA->id, 'user_id' => $this->teacherUserA2->id]);

        $this->studentUserA = User::factory()->create(['institution_id' => $this->instA->id, 'username' => 'doc1001']);
        $this->studentUserA->roles()->attach($roleStudent->id);
        $this->studentA = Student::factory()->create(['institution_id' => $this->instA->id, 'user_id' => $this->studentUserA->id]);

        $this->guardianUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->guardianUserA->roles()->attach($roleGuardian->id);
        $this->guardianA = Guardian::factory()->create(['institution_id' => $this->instA->id, 'user_id' => $this->guardianUserA->id, 'relationship' => 'MADRE']);
        $this->guardianA->students()->attach($this->studentA->id, ['is_primary' => true, 'is_active' => true]);

        $gradingA = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name' => 'Escala Alfa',
            'type' => 'QUANTITATIVE',
            'passing_score' => 3.0,
            'max_value' => 5.0,
            'min_value' => 0.0,
        ]);
        GradingScale::create([
            'institution_id' => $this->instA->id,
            'grading_system_id' => $gradingA->id,
            'name' => 'Superior',
            'min_score' => 4.6,
            'max_score' => 5.0,
            'order' => 1,
            'is_passing' => true,
        ]);
        GradingScale::create([
            'institution_id' => $this->instA->id,
            'grading_system_id' => $gradingA->id,
            'name' => 'Alto',
            'min_score' => 4.0,
            'max_score' => 4.5,
            'order' => 2,
            'is_passing' => true,
        ]);

        $this->yearA = AcademicYear::factory()->create(['institution_id' => $this->instA->id, 'grading_system_id' => $gradingA->id, 'year' => 2026]);
        $this->periodA1 = Period::create(['institution_id' => $this->instA->id, 'academic_year_id' => $this->yearA->id, 'number' => 1, 'name' => 'P1', 'percentage' => 50.0, 'start_date' => '2026-02-01', 'end_date' => '2026-06-15', 'status' => 'CLOSED', 'is_active' => true]);
        $this->periodA2 = Period::create(['institution_id' => $this->instA->id, 'academic_year_id' => $this->yearA->id, 'number' => 2, 'name' => 'P2', 'percentage' => 50.0, 'start_date' => '2026-07-01', 'end_date' => '2026-11-30', 'status' => 'ACTIVE', 'is_active' => true]);

        $this->courseA6 = Course::factory()->create(['institution_id' => $this->instA->id, 'level' => 6, 'name' => 'Sexto Alfa', 'academic_stage' => 'BASIC_SECONDARY']);
        $this->courseA7 = Course::factory()->create(['institution_id' => $this->instA->id, 'level' => 7, 'name' => 'Septimo Alfa', 'academic_stage' => 'BASIC_SECONDARY']);

        $this->sectionA = Section::factory()->create([
            'institution_id' => $this->instA->id,
            'course_id' => $this->courseA6->id,
            'academic_year_id' => $this->yearA->id,
            'name' => '6A',
        ]);

        $this->enrollmentA = Enrollment::create([
            'institution_id' => $this->instA->id,
            'student_id' => $this->studentA->id,
            'section_id' => $this->sectionA->id,
            'academic_year_id' => $this->yearA->id,
            'status' => 'ACTIVE',
            'enrollment_date' => '2026-01-15',
            'is_active' => true,
        ]);

        $this->subjectA1 = Subject::factory()->create(['institution_id' => $this->instA->id, 'name' => 'Matematicas']);
        $this->courseSubjectA1 = CourseSubject::create(['institution_id' => $this->instA->id, 'course_id' => $this->courseA6->id, 'subject_id' => $this->subjectA1->id, 'is_active' => true]);
        
        // Teacher A1 is assigned to 6A Math
        $this->assignmentA1 = AcademicAssignment::create([
            'institution_id' => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'section_id' => $this->sectionA->id,
            'course_subject_id' => $this->courseSubjectA1->id,
            'teacher_id' => $this->teacherA1->id,
            'is_active' => true,
        ]);

        // PeriodResult for Period 1
        PeriodResult::create([
            'institution_id' => $this->instA->id,
            'enrollment_id' => $this->enrollmentA->id,
            'period_id' => $this->periodA1->id,
            'course_subject_id' => $this->courseSubjectA1->id,
            'subject_average' => 4.5,
            'accumulated_average' => 4.5,
        ]);

        // 2. Institution B Setup
        $this->instB = Institution::factory()->create([
            'name' => 'Colegio Beta',
            'city' => 'Medellin',
            'district' => 'Poblado',
            'address' => 'Carrera 43A # 1-50',
            'nit' => '800999888-2',
            'dane_code' => '222002',
            'icfes_code' => '654321',
            'phone' => '3118889900',
            'rector_name' => 'Rector Beta',
        ]);

        $this->adminB = User::factory()->create(['institution_id' => $this->instB->id]);
        $this->adminB->roles()->attach($roleAdmin->id);
    }

    /**
     * B-001: Que institution_id realmente forme parte de la ruta física y que dos instituciones
     * con matrículas y períodos idénticos no colisionen en el sistema de archivos.
     */
    public function test_report_card_storage_path_is_partitioned_by_institution(): void
    {
        $service = app(ReportCardService::class);
        $rcA = $service->generateForStudent($this->enrollmentA->id, $this->periodA1->id, ReportType::PERIOD, false, $this->adminA);

        // Path must start with report-cards/{institution_id}/
        $this->assertStringStartsWith("report-cards/{$this->instA->id}/{$this->yearA->id}/{$this->periodA1->id}/", $rcA->report_path);
        $this->assertStringContainsString("boletin-{$this->enrollmentA->id}-period-{$this->periodA1->id}.pdf", $rcA->report_path);
        $this->assertTrue(Storage::disk('local')->exists($rcA->report_path));

        // Now simulate Institution B with enrollment having same student document
        $userStudentB = User::factory()->create(['institution_id' => $this->instB->id, 'username' => 'doc1001']);
        $studentB = Student::factory()->create(['institution_id' => $this->instB->id, 'user_id' => $userStudentB->id]);
        $gradingB = GradingSystem::create(['institution_id' => $this->instB->id, 'name' => 'Beta Scale', 'type' => 'QUANTITATIVE', 'passing_score' => 3.0, 'max_value' => 5.0, 'min_value' => 0.0]);
        GradingScale::create(['institution_id' => $this->instB->id, 'grading_system_id' => $gradingB->id, 'name' => 'Aprobado', 'min_score' => 3.0, 'max_score' => 5.0, 'order' => 1, 'is_passing' => true]);
        $yearB = AcademicYear::factory()->create(['institution_id' => $this->instB->id, 'grading_system_id' => $gradingB->id]);
        $periodB = Period::create(['institution_id' => $this->instB->id, 'academic_year_id' => $yearB->id, 'number' => 1, 'name' => 'P1', 'percentage' => 100.0, 'start_date' => '2026-02-01', 'end_date' => '2026-11-30', 'status' => 'CLOSED', 'is_active' => true]);
        $courseB = Course::factory()->create(['institution_id' => $this->instB->id, 'academic_stage' => 'BASIC_SECONDARY']);
        $sectionB = Section::factory()->create(['institution_id' => $this->instB->id, 'course_id' => $courseB->id, 'academic_year_id' => $yearB->id]);
        $enrollmentB = Enrollment::create(['institution_id' => $this->instB->id, 'student_id' => $studentB->id, 'section_id' => $sectionB->id, 'academic_year_id' => $yearB->id, 'status' => 'ACTIVE', 'enrollment_date' => '2026-01-15', 'is_active' => true]);
        $subjectB = Subject::factory()->create(['institution_id' => $this->instB->id]);
        $csB = CourseSubject::create(['institution_id' => $this->instB->id, 'course_id' => $courseB->id, 'subject_id' => $subjectB->id]);
        PeriodResult::create(['institution_id' => $this->instB->id, 'enrollment_id' => $enrollmentB->id, 'period_id' => $periodB->id, 'course_subject_id' => $csB->id, 'subject_average' => 4.0, 'accumulated_average' => 4.0]);

        $rcB = $service->generateForStudent($enrollmentB->id, $periodB->id, ReportType::PERIOD, false, $this->adminB);

        $this->assertStringStartsWith("report-cards/{$this->instB->id}/{$yearB->id}/{$periodB->id}/", $rcB->report_path);
        // Both files exist independently in storage
        $this->assertTrue(Storage::disk('local')->exists($rcA->report_path));
        $this->assertTrue(Storage::disk('local')->exists($rcB->report_path));
        $this->assertNotEquals($rcA->report_path, $rcB->report_path);
    }

    /**
     * B-002: La generación jamás usa un usuario de otro tenant y requiere responsable explícito sin Auth.
     */
    public function test_report_card_generation_never_uses_user_from_another_tenant(): void
    {
        $service = app(ReportCardService::class);

        // Attempting to generate for Enrollment A passing Admin B must fail with exception
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('El usuario responsable no pertenece a la institución de la matrícula.');

        $service->generateForStudent($this->enrollmentA->id, $this->periodA1->id, ReportType::PERIOD, false, $this->adminB);
    }

    /**
     * B-002: Ejecución desatendida sin Auth::user() exige responsable explícito y persiste institution_id limpiamente.
     */
    public function test_report_card_generation_without_auth_has_explicit_generator_behavior(): void
    {
        $service = app(ReportCardService::class);

        // Sin Auth y sin param => falla explícitamente sin inventar User::first()
        try {
            $service->generateForStudent($this->enrollmentA->id, $this->periodA1->id, ReportType::PERIOD, false, null);
            $this->fail('Debió lanzar InvalidArgumentException por falta de usuario responsable.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('Debe especificarse el usuario responsable', $e->getMessage());
        }

        // Con responsable explícito => persiste con institution_id correcto
        $rc = $service->generateForStudent($this->enrollmentA->id, $this->periodA1->id, ReportType::PERIOD, false, $this->adminA);
        $this->assertNotNull($rc->id);
        $this->assertEquals($this->instA->id, $rc->institution_id);
        $this->assertEquals($this->adminA->id, $rc->generated_by);
    }

    /**
     * B-003: ReportDataBuilder jamás recurre a otra institución como fallback.
     */
    public function test_report_data_builder_never_falls_back_to_another_institution(): void
    {
        $builder = app(ReportDataBuilder::class);

        // Matrícula huérfana sin institución existente
        $orphanEnrollment = new Enrollment();
        $orphanEnrollment->id = 9999;
        $orphanEnrollment->institution_id = 99999; // Inexistente

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('No se pudo determinar la institución para la matrícula');

        $builder->buildReportData($orphanEnrollment, $this->periodA1, ReportType::PERIOD);
    }

    /**
     * B-004: La resolución del siguiente grado en promoción está acotada al tenant.
     */
    public function test_next_course_resolution_is_tenant_scoped(): void
    {
        // En Institución B creamos un curso de nivel 7 con nombre llamativo
        Course::factory()->create([
            'institution_id' => $this->instB->id,
            'level' => 7,
            'name' => 'Septimo Colegio B Infiltrado',
            'academic_stage' => 'BASIC_SECONDARY'
        ]);

        // Creamos resultado final promovido para Enrollment A (que está en nivel 6)
        FinalResult::create([
            'institution_id' => $this->instA->id,
            'enrollment_id' => $this->enrollmentA->id,
            'final_average' => 4.5,
            'final_status' => 'PROMOTED',
            'is_promoted' => true,
        ]);

        FinalSubjectResult::create([
            'institution_id' => $this->instA->id,
            'enrollment_id' => $this->enrollmentA->id,
            'course_subject_id' => $this->courseSubjectA1->id,
            'final_average' => 4.5,
            'final_status' => 'PASSED',
            'is_approved' => true,
        ]);

        $summaryService = app(StudentSummaryService::class);
        $summary = $summaryService->make($this->enrollmentA, null);

        // El próximo grado DEBE ser de la Institución A ('SEPTIMO ALFA'), no de la Institución B
        $this->assertEquals('SEPTIMO ALFA', $summary->next_grade_name);
        $this->assertNotEquals('SEPTIMO COLEGIO B INFILTRADO', $summary->next_grade_name);
    }

    /**
     * B-005: El Blade no contiene datos geográficos ni de código fijos hardcodeados.
     */
    public function test_report_card_template_has_no_hardcoded_institution_identity(): void
    {
        // Instancia de institución con campos de ubicación vacíos
        $blankInst = new \stdClass();
        $blankInst->name = 'Colegio Desconocido';
        $blankInst->dane_code = null;
        $blankInst->nit = null;
        $blankInst->address = null;
        $blankInst->phone = null;
        $blankInst->rector_name = 'Rector X';
        $blankInst->resolution = null;
        $blankInst->city = null;
        $blankInst->district = null;
        $blankInst->icfes_code = null;

        $builder = app(ReportDataBuilder::class);
        $reportData = $builder->buildReportData($this->enrollmentA, $this->periodA1, ReportType::PERIOD, [
            'institution' => $blankInst
        ]);

        $html = view('reports.report-card', ['data' => $reportData])->render();

        // Verificar que NO aparezcan los datos fijos anteriores
        $this->assertStringNotContainsString('Santander de Quilichao', $html);
        $this->assertStringNotContainsString('Indígena de Canoas', $html);
        $this->assertStringNotContainsString('Las Vueltas', $html);
        $this->assertStringNotContainsString('073528', $html);
    }

    /**
     * B-006: Estudiante no puede generar boletines (solo ver/descargar).
     */
    public function test_student_cannot_generate_report_card(): void
    {
        $this->actingAs($this->studentUserA);

        $res = $this->postJson("/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->periodA1->id}");
        $this->assertTrue(in_array($res->status(), [403, 404]));

        $resFinal = $this->postJson("/api/report-cards/student/{$this->enrollmentA->id}/final");
        $this->assertTrue(in_array($resFinal->status(), [403, 404]));
    }

    /**
     * B-006: Acudiente no puede generar boletines.
     */
    public function test_guardian_cannot_generate_report_card(): void
    {
        $this->actingAs($this->guardianUserA);

        $res = $this->postJson("/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->periodA1->id}");
        $this->assertTrue(in_array($res->status(), [403, 404]));
    }

    /**
     * B-006: Docente solo puede generar boletines para secciones donde tiene asignación.
     */
    public function test_teacher_can_generate_only_authorized_report_cards(): void
    {
        // Teacher A1 has assignment in sectionA -> Sube a 200 OK
        $this->actingAs($this->teacherUserA1);
        $resOk = $this->postJson("/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->periodA1->id}", ['preview' => true]);
        $resOk->assertOk();

        // Teacher A2 has NO assignment in sectionA -> Rechaza con 403 Forbidden
        $this->actingAs($this->teacherUserA2);
        $resDeny = $this->postJson("/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->periodA1->id}");
        $resDeny->assertForbidden();

        // Teacher A2 cannot generate sectionPeriod for Section A
        $resDenySec = $this->postJson("/api/report-cards/section/{$this->sectionA->id}/period/{$this->periodA1->id}");
        $resDenySec->assertForbidden();
    }

    /**
     * B-007: El período debe pertenecer estrictamente al año académico de la matrícula / sección.
     */
    public function test_period_must_belong_to_enrollment_academic_year(): void
    {
        $this->actingAs($this->adminA);

        // Crear otro año lectivo en la misma institución A
        $yearAPast = AcademicYear::factory()->create([
            'institution_id' => $this->instA->id,
            'grading_system_id' => $this->yearA->grading_system_id,
            'year' => 2025,
        ]);
        $periodPast = Period::create([
            'institution_id' => $this->instA->id,
            'academic_year_id' => $yearAPast->id,
            'number' => 1,
            'name' => 'P1 2025',
            'percentage' => 100.0,
            'start_date' => '2025-02-01',
            'end_date' => '2025-11-30',
            'status' => 'CLOSED',
            'is_active' => false
        ]);

        // Enrollment A es de Year 2026; PeriodPast es de Year 2025 => 422 Unprocessable
        $resStudent = $this->postJson("/api/report-cards/student/{$this->enrollmentA->id}/period/{$periodPast->id}");
        $resStudent->assertStatus(422)
            ->assertJsonValidationErrors(['period_id']);

        $resSection = $this->postJson("/api/report-cards/section/{$this->sectionA->id}/period/{$periodPast->id}");
        $resSection->assertStatus(422)
            ->assertJsonValidationErrors(['period_id']);
    }

    /**
     * B-008: Acceso cross-tenant a ReportCard devuelve 404 (denyAsNotFound), nunca 403 ni 200.
     */
    public function test_cross_tenant_report_card_access_returns_404(): void
    {
        // Generar boletín legítimo en Institución A
        $service = app(ReportCardService::class);
        $rcA = $service->generateForStudent($this->enrollmentA->id, $this->periodA1->id, ReportType::PERIOD, false, $this->adminA);

        // Admin B intenta consultar y descargar el boletín de A
        $this->actingAs($this->adminB);

        $resShow = $this->getJson("/api/report-cards/{$rcA->id}");
        $resShow->assertNotFound();

        $resDownload = $this->getJson("/api/report-cards/{$rcA->id}/download");
        $resDownload->assertNotFound();

        // Admin B intenta generar para Enrollment A
        $resGen = $this->postJson("/api/report-cards/student/{$this->enrollmentA->id}/period/{$this->periodA1->id}");
        $resGen->assertNotFound();
    }

    /**
     * B-006 / B-008: Generación de sección preserva aislamiento multi-tenant.
     */
    public function test_section_report_generation_preserves_tenant_isolation(): void
    {
        // Admin B intenta generar boletines de Section A (de Institución A)
        $this->actingAs($this->adminB);

        $res = $this->postJson("/api/report-cards/section/{$this->sectionA->id}/period/{$this->periodA1->id}");
        $res->assertNotFound();
    }
}
