<?php

namespace Tests\Feature\Api;

use App\Enums\AcademicYearStatus;
use App\Enums\AttendanceStatus;
use App\Enums\RecoveryStatus;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Area;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\FinalSubjectResult;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Recovery;
use App\Models\ReportObservation;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ActivityService;
use App\Services\EnrollmentService;
use App\Services\PeriodService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AcademicOperationsPhaseC2Test extends TestCase
{
    use RefreshDatabase;

    private Institution $instA;
    private Institution $instB;
    private User $adminA;
    private User $adminB;
    private User $teacherUserA;
    private Teacher $teacherA;
    private GradingSystem $gradingSystemA;
    private AcademicYear $yearA;
    private Period $period1A;
    private Period $period2A;
    private Course $courseA;
    private Section $sectionA;
    private CourseSubject $csA;
    private AcademicAssignment $assignmentA;
    private Student $studentA;
    private Enrollment $enrollmentA;
    private EnrollmentSubject $enrollmentSubjectA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
        $docenteRole = Role::where('name', 'DOCENTE')->first();

        // 1. Institución A y B
        $this->instA = Institution::create(['name' => 'Institución A', 'is_active' => true]);
        $this->instB = Institution::create(['name' => 'Institución B', 'is_active' => true]);

        // 2. Usuarios Administradores
        $this->adminA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->adminA->roles()->attach($adminRole);

        $this->adminB = User::factory()->create(['institution_id' => $this->instB->id]);
        $this->adminB->roles()->attach($adminRole);

        // 3. Docente en Institución A
        $this->teacherUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->teacherUserA->roles()->attach($docenteRole);
        $this->teacherA = Teacher::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $this->teacherUserA->id,
            'document'       => 'DOC-C2-A',
            'is_active'      => true,
        ]);

        // 4. Sistema de Calificación y Escalas
        $this->gradingSystemA = GradingSystem::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Tradicional A',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 2,
            'is_active'      => true,
        ]);

        GradingScale::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'name'              => 'Bajo',
            'min_score'         => 0.0,
            'max_score'         => 2.99,
            'passing'           => false,
        ]);

        GradingScale::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'name'              => 'Básico',
            'min_score'         => 3.0,
            'max_score'         => 3.99,
            'passing'           => true,
        ]);

        // 5. Año Académico en Institución A
        $this->yearA = AcademicYear::create([
            'institution_id'    => $this->instA->id,
            'grading_system_id' => $this->gradingSystemA->id,
            'year'              => 2026,
            'status'            => AcademicYearStatus::ACTIVE->value,
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        // 6. Períodos en Año A
        $this->period1A = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => 'Período 1',
            'number'           => 1,
            'percentage'       => 50,
            'start_date'       => '2026-01-15',
            'end_date'         => '2026-06-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period2A = Period::create([
            'institution_id'   => $this->instA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => 'Período 2',
            'number'           => 2,
            'percentage'       => 50,
            'start_date'       => '2026-06-16',
            'end_date'         => '2026-11-30',
            'status'           => 'INACTIVE',
            'is_active'        => false,
        ]);

        // 7. Estructura Académica (Curso, Sección, Asignatura)
        $this->courseA = Course::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Grado 10 C2',
            'level'          => 10,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->sectionA = Section::create([
            'institution_id'   => $this->instA->id,
            'course_id'        => $this->courseA->id,
            'academic_year_id' => $this->yearA->id,
            'name'             => '10-A',
            'is_active'        => true,
        ]);

        $areaA = Area::create([
            'institution_id' => $this->instA->id,
            'name'           => 'Matemáticas C2',
            'is_active'      => true,
        ]);

        $subjectA = Subject::create([
            'institution_id' => $this->instA->id,
            'area_id'        => $areaA->id,
            'name'           => 'Álgebra',
            'code'           => 'ALG-10',
            'is_active'      => true,
        ]);

        $this->csA = CourseSubject::create([
            'institution_id' => $this->instA->id,
            'course_id'      => $this->courseA->id,
            'subject_id'     => $subjectA->id,
            'weekly_hours'   => 4,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        // 8. Asignación Académica
        $this->assignmentA = AcademicAssignment::create([
            'institution_id'    => $this->instA->id,
            'academic_year_id'  => $this->yearA->id,
            'course_subject_id' => $this->csA->id,
            'section_id'        => $this->sectionA->id,
            'teacher_id'        => $this->teacherA->id,
            'is_active'         => true,
        ]);

        // 9. Estudiante y Matrícula
        $stdUserA = User::factory()->create(['institution_id' => $this->instA->id]);
        $this->studentA = Student::create([
            'institution_id' => $this->instA->id,
            'user_id'        => $stdUserA->id,
            'document'       => 'STD-C2-A',
            'is_active'      => true,
        ]);

        $this->enrollmentA = Enrollment::create([
            'institution_id'   => $this->instA->id,
            'student_id'       => $this->studentA->id,
            'section_id'       => $this->sectionA->id,
            'academic_year_id' => $this->yearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-20',
            'is_active'        => true,
        ]);

        $this->enrollmentSubjectA = EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->csA->id,
            'type'              => 'REQUIRED',
            'status'            => 'ENROLLED',
            'selected_at'       => now(),
            'is_active'         => true,
        ]);
    }

    // =========================================================================
    // H-10: CONCURRENCIA DE PORCENTAJES DE ACTIVIDADES
    // =========================================================================

    /**
     * 1. Creación de actividad con porcentaje válido es exitosa.
     */
    public function test_h10_crear_actividad_con_porcentaje_valido_es_exitosa(): void
    {
        $response = $this->actingAs($this->teacherUserA)->postJson("/api/assignments/{$this->assignmentA->id}/activities", [
            'period_id'        => $this->period1A->id,
            'name'             => 'Taller Álgebra 1',
            'type'             => 'TALLER',
            'percentage'       => 30,
            'max_score'        => 5.0,
            'calculation_type' => 'AVERAGE',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('activities', [
            'assignment_id' => $this->assignmentA->id,
            'period_id'     => $this->period1A->id,
            'name'          => 'Taller Álgebra 1',
            'percentage'    => 30,
        ]);
    }

    /**
     * 2. Creación de actividad que supere el 100% acumulado es rechazada con 422.
     */
    public function test_h10_crear_actividad_superando_100_es_rechazada(): void
    {
        Activity::create([
            'institution_id'   => $this->instA->id,
            'assignment_id'    => $this->assignmentA->id,
            'period_id'        => $this->period1A->id,
            'name'             => 'Examen 1',
            'type'             => 'EXAMEN',
            'percentage'       => 70,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        // Intento de agregar 35% cuando solo restan 30%
        $response = $this->actingAs($this->teacherUserA)->postJson("/api/assignments/{$this->assignmentA->id}/activities", [
            'period_id'        => $this->period1A->id,
            'name'             => 'Examen 2',
            'type'             => 'EXAMEN',
            'percentage'       => 35,
            'max_score'        => 5.0,
            'calculation_type' => 'AVERAGE',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['percentage']);
    }

    /**
     * 3. Update considerando correctamente la propia Activity (excluye su propio id).
     */
    public function test_h10_actualizar_actividad_considerando_su_propio_porcentaje(): void
    {
        $act1 = Activity::create([
            'institution_id'   => $this->instA->id,
            'assignment_id'    => $this->assignmentA->id,
            'period_id'        => $this->period1A->id,
            'name'             => 'Act 1',
            'type'             => 'TALLER',
            'percentage'       => 60,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        $act2 = Activity::create([
            'institution_id'   => $this->instA->id,
            'assignment_id'    => $this->assignmentA->id,
            'period_id'        => $this->period1A->id,
            'name'             => 'Act 2',
            'type'             => 'TALLER',
            'percentage'       => 40,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        // Actualizar Act 2 de 40% a 35% -> Válido (total 95%)
        $resValid = $this->actingAs($this->teacherUserA)->putJson("/api/activities/{$act2->id}", [
            'percentage' => 35,
        ]);
        $resValid->assertStatus(200);
        $this->assertEquals(35, (float) $act2->fresh()->percentage);

        // Actualizar Act 2 a 45% -> Inválido (60 + 45 = 105% > 100%)
        $resInvalid = $this->actingAs($this->teacherUserA)->putJson("/api/activities/{$act2->id}", [
            'percentage' => 45,
        ]);
        $resInvalid->assertStatus(422);
    }

    /**
     * 4. Actividad con notas no permite modificar porcentaje ni desactivar.
     */
    public function test_h10_actividad_con_notas_bloquea_porcentaje_y_desactivacion(): void
    {
        $act = Activity::create([
            'institution_id'   => $this->instA->id,
            'assignment_id'    => $this->assignmentA->id,
            'period_id'        => $this->period1A->id,
            'name'             => 'Actividad con Notas',
            'type'             => 'TALLER',
            'percentage'       => 50,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        Grade::create([
            'institution_id' => $this->instA->id,
            'enrollment_id'  => $this->enrollmentA->id,
            'activity_id'    => $act->id,
            'value'          => 4.5,
            'graded_by'      => $this->teacherUserA->id,
        ]);

        // Intento de desactivar
        $resDeact = $this->actingAs($this->teacherUserA)->deleteJson("/api/activities/{$act->id}");
        $resDeact->assertStatus(422);

        // Intento de cambiar porcentaje (no se altera porque hasGrades filtra campos a solo name/due_date)
        $this->actingAs($this->teacherUserA)->putJson("/api/activities/{$act->id}", [
            'name'       => 'Nuevo Nombre',
            'percentage' => 30,
        ]);
        $this->assertEquals(50, (float) $act->fresh()->percentage);
        $this->assertEquals('Nuevo Nombre', $act->fresh()->name);
    }

    /**
     * 5. Concurrencia REAL con dos conexiones/procesos MySQL:
     * Comprueba LOCK WAIT sobre AcademicAssignment en MySQL y que el total nunca supera 100%.
     */
    public function test_h10_concurrencia_real_dos_conexiones_mysql_bloqueo_assignment(): void
    {
        config(['database.connections.mysql.database' => 'sistema_gestion_nota']);
        DB::purge('mysql');

        $connA = DB::connection('mysql');
        $idA = (int) $connA->select('SELECT CONNECTION_ID() as id')[0]->id;

        // Estructura real en MySQL
        $inst = Institution::on('mysql')->create(['name' => 'Inst Conc H10 ' . uniqid(), 'is_active' => true]);
        $gs = GradingSystem::on('mysql')->firstOrCreate(
            ['institution_id' => $inst->id],
            ['name' => '0-5', 'type' => 'QUANTITATIVE', 'min_value' => 0.0, 'max_value' => 5.0, 'passing_score' => 3.0, 'decimal_places' => 2, 'is_active' => true]
        );
        $year = AcademicYear::on('mysql')->create([
            'institution_id'    => $inst->id,
            'grading_system_id' => $gs->id,
            'year'              => '2026',
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-12-31',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);
        $period = Period::on('mysql')->create([
            'institution_id' => $inst->id,
            'academic_year_id' => $year->id,
            'name' => 'P1 Conc H10',
            'number' => 1,
            'percentage' => 100,
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30',
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);
        $course = Course::on('mysql')->create([
            'institution_id' => $inst->id,
            'name' => 'Grado 10 H10 ' . uniqid(),
            'level' => 10,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active' => true,
        ]);
        $section = Section::on('mysql')->create([
            'institution_id' => $inst->id,
            'course_id' => $course->id,
            'academic_year_id' => $year->id,
            'name' => '10-A',
            'is_active' => true,
        ]);
        $area = Area::on('mysql')->create(['institution_id' => $inst->id, 'name' => 'Area ' . uniqid(), 'is_active' => true]);
        $subj = Subject::on('mysql')->create(['institution_id' => $inst->id, 'area_id' => $area->id, 'name' => 'Materia ' . uniqid(), 'code' => 'MAT-' . rand(100, 999), 'is_active' => true]);
        $cs = CourseSubject::on('mysql')->create([
            'institution_id' => $inst->id,
            'course_id' => $course->id,
            'subject_id' => $subj->id,
            'weekly_hours' => 3,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);
        $tUser = User::on('mysql')->create([
            'institution_id' => $inst->id,
            'first_name' => 'Docente',
            'last_name' => 'H10',
            'username' => 'prof_h10_' . uniqid(),
            'email' => 'prof_h10_' . uniqid() . '@example.com',
            'password_hash' => bcrypt('secret123'),
            'is_active' => true,
        ]);
        $tUser->roles()->attach(2);
        $teacher = Teacher::on('mysql')->create([
            'institution_id' => $inst->id,
            'user_id' => $tUser->id,
            'document' => 'DOC-' . rand(10000, 99999),
            'is_active' => true,
        ]);
        $assignment = AcademicAssignment::on('mysql')->create([
            'institution_id' => $inst->id,
            'academic_year_id' => $year->id,
            'course_subject_id' => $cs->id,
            'section_id' => $section->id,
            'teacher_id' => $teacher->id,
            'is_active' => true,
        ]);

        // Actividad base con 70%
        Activity::on('mysql')->create([
            'institution_id'   => $inst->id,
            'assignment_id'    => $assignment->id,
            'period_id'        => $period->id,
            'name'             => 'Actividad 70%',
            'type'             => 'TALLER',
            'percentage'       => 70,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        try {
            // Proceso A inicia transacción y adquiere FOR UPDATE sobre AcademicAssignment
            $connA->beginTransaction();
            $connA->select("SELECT * FROM academic_assignments WHERE id = ? FOR UPDATE", [$assignment->id]);

            // Proceso B inicia subproceso PHP ejecutando ActivityService::create() para 20%
            $childScript = tempnam(sys_get_temp_dir(), 'child_h10_') . '.php';
            file_put_contents($childScript, '<?php
require_once "c:/laragon/www/sistema_gestion_nota/vendor/autoload.php";
$app = require_once "c:/laragon/www/sistema_gestion_nota/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

config(["database.default" => "mysql"]);
config(["database.connections.mysql.database" => "sistema_gestion_nota"]);
Illuminate\Support\Facades\DB::purge("mysql");

$conn = Illuminate\Support\Facades\DB::connection("mysql");
$connId = (int) $conn->select("SELECT CONNECTION_ID() as id")[0]->id;
echo "CHILD_READY:" . $connId . "\n";
flush();

$assignmentId = (int) $argv[1];
$periodId = (int) $argv[2];

$assignment = \App\Models\AcademicAssignment::on("mysql")->findOrFail($assignmentId);
$service = app(\App\Services\ActivityService::class);

$caughtExceptionClass = null;
$caughtExceptionMessage = null;

try {
    $service->create($assignment, [
        "period_id"        => $periodId,
        "name"             => "Actividad 20% Concurrente B",
        "type"             => "TALLER",
        "percentage"       => 20,
        "max_score"        => 5.0,
        "calculation_type" => "AVERAGE",
    ]);
} catch (\Illuminate\Validation\ValidationException $e) {
    $caughtExceptionClass = get_class($e);
    $caughtExceptionMessage = $e->getMessage();
} catch (\Throwable $e) {
    $caughtExceptionClass = get_class($e);
    $caughtExceptionMessage = $e->getMessage();
}

echo json_encode([
    "child_conn_id"     => $connId,
    "exception_class"   => $caughtExceptionClass,
    "exception_message" => $caughtExceptionMessage,
]);
');

            $cmd = "php " . escapeshellarg($childScript) . " {$assignment->id} {$period->id}";
            $descriptors = [0 => ["pipe", "r"], 1 => ["pipe", "w"], 2 => ["pipe", "w"]];
            $proc = proc_open($cmd, $descriptors, $pipes);

            $readyLine = fgets($pipes[1]);
            preg_match('/CHILD_READY:(\d+)/', $readyLine, $m);
            $this->assertNotEmpty($m, 'B debió inicializar.');
            $idB = (int) $m[1];

            // Comprobar que B entra en LOCK WAIT en InnoDB sobre el lock de AcademicAssignment de A
            $bWasBlocked = false;
            for ($i = 0; $i < 30; $i++) {
                usleep(100000); // 100ms
                $waiting = $connA->select(
                    "SELECT * FROM information_schema.innodb_trx WHERE trx_mysql_thread_id = ? AND trx_state = 'LOCK WAIT'",
                    [$idB]
                );
                if (!empty($waiting)) {
                    $bWasBlocked = true;
                    break;
                }
            }
            $this->assertTrue($bWasBlocked, "B debió quedar en LOCK WAIT esperando a AcademicAssignment.");

            // Conexión A crea su propia actividad de 20% (el total pasa a 70 + 20 = 90%) y hace COMMIT
            Activity::on('mysql')->create([
                'institution_id'   => $inst->id,
                'assignment_id'    => $assignment->id,
                'period_id'        => $period->id,
                'name'             => 'Actividad 20% de A',
                'type'             => 'TALLER',
                'percentage'       => 20,
                'calculation_type' => 'AVERAGE',
                'is_active'        => true,
            ]);
            $connA->commit();

            // Leer resultado de B
            $childOutput = stream_get_contents($pipes[1]);
            fclose($pipes[0]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
            @unlink($childScript);

            $resultB = json_decode($childOutput, true);
            $this->assertNotNull($resultB, "B debió retornar JSON.");
            $this->assertEquals(\Illuminate\Validation\ValidationException::class, $resultB['exception_class']);
            $this->assertStringContainsString('excede el límite', $resultB['exception_message']);

            // Estado final en MySQL: exactamente 90%, nunca 110%
            $finalTotal = (float) Activity::on('mysql')
                ->where('assignment_id', $assignment->id)
                ->where('period_id', $period->id)
                ->where('is_active', true)
                ->sum('percentage');
            $this->assertEquals(90.0, $finalTotal);
        } finally {
            if ($connA->transactionLevel() > 0) {
                $connA->rollBack();
            }
        }
    }

    // =========================================================================
    // H-11: CONCURRENCIA DE ACTIVACIÓN DE PERIOD
    // =========================================================================

    /**
     * 6. Activación válida de un período inactive en un año active.
     */
    public function test_h11_activacion_valida_de_periodo(): void
    {
        // Período 1 lo cerramos para permitir activar Período 2
        $this->period1A->update(['status' => 'CLOSED']);

        $response = $this->actingAs($this->adminA)->postJson("/api/periods/{$this->period2A->id}/activate");
        $response->assertStatus(200)
            ->assertJson([
                'message'        => 'Período activado correctamente.',
                'current_period' => $this->period2A->id,
            ]);

        $this->assertEquals('ACTIVE', $this->period2A->fresh()->status);
        $this->assertTrue($this->period2A->fresh()->is_active);
    }

    /**
     * 7. Activación idempotente si el período ya está active.
     */
    public function test_h11_activacion_idempotente_si_ya_esta_active(): void
    {
        $response = $this->actingAs($this->adminA)->postJson("/api/periods/{$this->period1A->id}/activate");
        $response->assertStatus(200);
        $this->assertEquals('ACTIVE', $this->period1A->fresh()->status);
    }

    /**
     * 8. No permite activar si ya existe otro período active en el mismo año.
     */
    public function test_h11_no_permite_activar_si_ya_existe_otro_periodo_activo(): void
    {
        // period1A ya está ACTIVE
        $response = $this->actingAs($this->adminA)->postJson("/api/periods/{$this->period2A->id}/activate");
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['period']);
    }

    /**
     * 9. Regla del período anterior: no permite activar período 2 si período 1 no está CLOSED.
     */
    public function test_h11_no_permite_activar_si_periodo_anterior_no_esta_closed(): void
    {
        $this->period1A->update(['status' => 'INACTIVE']);

        $response = $this->actingAs($this->adminA)->postJson("/api/periods/{$this->period2A->id}/activate");
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['period']);
    }

    /**
     * 10. No permite activar período en año académico no ACTIVE.
     */
    public function test_h11_no_permite_activar_en_ano_academico_inactivo(): void
    {
        $this->yearA->update(['status' => AcademicYearStatus::INACTIVE->value]);

        $response = $this->actingAs($this->adminA)->postJson("/api/periods/{$this->period1A->id}/activate");
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['period']);
    }

    /**
     * 11. No permite activar período en estado CLOSED.
     */
    public function test_h11_no_permite_activar_periodo_cerrado(): void
    {
        $this->period1A->update(['status' => 'CLOSED']);

        $response = $this->actingAs($this->adminA)->postJson("/api/periods/{$this->period1A->id}/activate");
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['period']);
    }

    /**
     * 12. Concurrencia REAL con dos conexiones/procesos MySQL:
     * Comprueba LOCK WAIT sobre AcademicYear en MySQL y que exactamente un período queda ACTIVE.
     */
    public function test_h11_concurrencia_real_dos_conexiones_mysql_bloqueo_academic_year(): void
    {
        config(['database.connections.mysql.database' => 'sistema_gestion_nota']);
        DB::purge('mysql');

        $connA = DB::connection('mysql');
        $idA = (int) $connA->select('SELECT CONNECTION_ID() as id')[0]->id;

        $inst = Institution::on('mysql')->create(['name' => 'Inst Conc H11 ' . uniqid(), 'is_active' => true]);
        $gs = GradingSystem::on('mysql')->firstOrCreate(
            ['institution_id' => $inst->id],
            ['name' => '0-5', 'type' => 'QUANTITATIVE', 'min_value' => 0.0, 'max_value' => 5.0, 'passing_score' => 3.0, 'decimal_places' => 2, 'is_active' => true]
        );
        $year = AcademicYear::on('mysql')->create([
            'institution_id'    => $inst->id,
            'grading_system_id' => $gs->id,
            'year'              => '2026',
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-12-31',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        $period1 = Period::on('mysql')->create([
            'institution_id' => $inst->id,
            'academic_year_id' => $year->id,
            'name' => 'Periodo 1 H11',
            'number' => 1,
            'percentage' => 50,
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30',
            'status' => 'INACTIVE',
            'is_active' => false,
        ]);

        $period2 = Period::on('mysql')->create([
            'institution_id' => $inst->id,
            'academic_year_id' => $year->id,
            'name' => 'Periodo 2 H11',
            'number' => 2,
            'percentage' => 50,
            'start_date' => '2026-07-01',
            'end_date' => '2026-11-30',
            'status' => 'INACTIVE',
            'is_active' => false,
        ]);

        try {
            // Proceso A inicia transacción y adquiere FOR UPDATE sobre AcademicYear
            $connA->beginTransaction();
            $connA->select("SELECT * FROM academic_years WHERE id = ? FOR UPDATE", [$year->id]);

            // Proceso B inicia subproceso PHP intentando activar Periodo 1
            $childScript = tempnam(sys_get_temp_dir(), 'child_h11_') . '.php';
            file_put_contents($childScript, '<?php
require_once "c:/laragon/www/sistema_gestion_nota/vendor/autoload.php";
$app = require_once "c:/laragon/www/sistema_gestion_nota/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

config(["database.default" => "mysql"]);
config(["database.connections.mysql.database" => "sistema_gestion_nota"]);
Illuminate\Support\Facades\DB::purge("mysql");

$conn = Illuminate\Support\Facades\DB::connection("mysql");
$connId = (int) $conn->select("SELECT CONNECTION_ID() as id")[0]->id;
echo "CHILD_READY:" . $connId . "\n";
flush();

$periodId = (int) $argv[1];
$period = \App\Models\Period::on("mysql")->findOrFail($periodId);
$service = app(\App\Services\PeriodService::class);

$caughtExceptionClass = null;
$caughtExceptionMessage = null;

try {
    $service->activate($period);
} catch (\Illuminate\Validation\ValidationException $e) {
    $caughtExceptionClass = get_class($e);
    $caughtExceptionMessage = $e->getMessage();
} catch (\Throwable $e) {
    $caughtExceptionClass = get_class($e);
    $caughtExceptionMessage = $e->getMessage();
}

echo json_encode([
    "child_conn_id"     => $connId,
    "exception_class"   => $caughtExceptionClass,
    "exception_message" => $caughtExceptionMessage,
]);
');

            // Proceso B intenta activar Periodo 2
            $cmd = "php " . escapeshellarg($childScript) . " {$period2->id}";
            $descriptors = [0 => ["pipe", "r"], 1 => ["pipe", "w"], 2 => ["pipe", "w"]];
            $proc = proc_open($cmd, $descriptors, $pipes);

            $readyLine = fgets($pipes[1]);
            preg_match('/CHILD_READY:(\d+)/', $readyLine, $m);
            $this->assertNotEmpty($m, 'B debió inicializar.');
            $idB = (int) $m[1];

            // Comprobar que B entra en LOCK WAIT en InnoDB sobre AcademicYear de A
            $bWasBlocked = false;
            for ($i = 0; $i < 30; $i++) {
                usleep(100000); // 100ms
                $waiting = $connA->select(
                    "SELECT * FROM information_schema.innodb_trx WHERE trx_mysql_thread_id = ? AND trx_state = 'LOCK WAIT'",
                    [$idB]
                );
                if (!empty($waiting)) {
                    $bWasBlocked = true;
                    break;
                }
            }
            $this->assertTrue($bWasBlocked, "B debió quedar en LOCK WAIT esperando a AcademicYear.");

            // Conexión A activa Periodo 1 y hace COMMIT
            Period::on('mysql')->where('id', $period1->id)->update(['status' => 'ACTIVE', 'is_active' => true]);
            $connA->commit();

            // Leer resultado de B
            $childOutput = stream_get_contents($pipes[1]);
            fclose($pipes[0]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
            @unlink($childScript);

            $resultB = json_decode($childOutput, true);
            $this->assertNotNull($resultB, "B debió retornar JSON.");
            $this->assertEquals(\Illuminate\Validation\ValidationException::class, $resultB['exception_class']);

            // Estado final en MySQL: exactamente un período en ACTIVE
            $activeCount = Period::on('mysql')
                ->where('academic_year_id', $year->id)
                ->where('status', 'ACTIVE')
                ->count();
            $this->assertEquals(1, $activeCount);
        } finally {
            if ($connA->transactionLevel() > 0) {
                $connA->rollBack();
            }
        }
    }

    // =========================================================================
    // H-12: DESACTIVACIÓN DE ENROLLMENT_SUBJECT
    // =========================================================================

    /**
     * 13. Desactivación sin historial académico -> is_active=false.
     */
    public function test_h12_desactivacion_exitosa_sin_historial_academico(): void
    {
        $service = app(\App\Services\EnrollmentSubjectService::class);
        $result = $service->deactivate($this->enrollmentSubjectA);

        $this->assertFalse($result->is_active);
        $this->assertFalse($this->enrollmentSubjectA->fresh()->is_active);
    }

    /**
     * 14. Desactivación rechazada con Grade -> 422 y permanece activo.
     */
    public function test_h12_desactivacion_rechazada_con_grade(): void
    {
        $act = Activity::create([
            'institution_id'   => $this->instA->id,
            'assignment_id'    => $this->assignmentA->id,
            'period_id'        => $this->period1A->id,
            'name'             => 'Tarea Calificada',
            'type'             => 'TAREA',
            'percentage'       => 50,
            'calculation_type' => 'AVERAGE',
            'is_active'        => true,
        ]);

        Grade::create([
            'institution_id' => $this->instA->id,
            'enrollment_id'  => $this->enrollmentA->id,
            'activity_id'    => $act->id,
            'value'          => 4.0,
            'graded_by'      => $this->teacherUserA->id,
        ]);

        $response = $this->actingAs($this->adminA)->patchJson("/api/enrollment-subjects/{$this->enrollmentSubjectA->id}/deactivate");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['enrollment_subject']);
        $this->assertTrue($this->enrollmentSubjectA->fresh()->is_active);
    }

    /**
     * 15. Desactivación rechazada con Attendance -> 422 y permanece activo.
     */
    public function test_h12_desactivacion_rechazada_con_attendance(): void
    {
        Attendance::create([
            'institution_id' => $this->instA->id,
            'enrollment_id'  => $this->enrollmentA->id,
            'assignment_id'  => $this->assignmentA->id,
            'period_id'      => $this->period1A->id,
            'date'           => '2026-02-10',
            'status'         => AttendanceStatus::PRESENT,
            'recorded_by'    => $this->teacherUserA->id,
        ]);

        $response = $this->actingAs($this->adminA)->patchJson("/api/enrollment-subjects/{$this->enrollmentSubjectA->id}/deactivate");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['enrollment_subject']);
        $this->assertTrue($this->enrollmentSubjectA->fresh()->is_active);
    }

    /**
     * 16. Desactivación rechazada con PeriodResult -> 422 y permanece activo.
     */
    public function test_h12_desactivacion_rechazada_con_period_result(): void
    {
        PeriodResult::create([
            'institution_id'    => $this->instA->id,
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->period1A->id,
            'course_subject_id' => $this->csA->id,
            'subject_average'   => 3.8,
            'approval_status'   => 'APROBADO',
        ]);

        $response = $this->actingAs($this->adminA)->patchJson("/api/enrollment-subjects/{$this->enrollmentSubjectA->id}/deactivate");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['enrollment_subject']);
        $this->assertTrue($this->enrollmentSubjectA->fresh()->is_active);
    }

    /**
     * 17. Desactivación rechazada con FinalSubjectResult -> 422 y permanece activo.
     */
    public function test_h12_desactivacion_rechazada_con_final_subject_result(): void
    {
        FinalSubjectResult::create([
            'institution_id'    => $this->instA->id,
            'enrollment_id'     => $this->enrollmentA->id,
            'course_subject_id' => $this->csA->id,
            'final_average'     => 4.2,
            'approval_status'   => 'APROBADO',
        ]);

        $response = $this->actingAs($this->adminA)->patchJson("/api/enrollment-subjects/{$this->enrollmentSubjectA->id}/deactivate");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['enrollment_subject']);
        $this->assertTrue($this->enrollmentSubjectA->fresh()->is_active);
    }

    /**
     * 18. Desactivación rechazada con Recovery -> 422 y permanece activo.
     */
    public function test_h12_desactivacion_rechazada_con_recovery(): void
    {
        Recovery::create([
            'institution_id'  => $this->instA->id,
            'enrollment_id'   => $this->enrollmentA->id,
            'assignment_id'   => $this->assignmentA->id,
            'period_id'       => $this->period1A->id,
            'teacher_id'      => $this->teacherA->id,
            'previous_score'  => 2.5,
            'recovery_score'  => 3.5,
            'final_score'     => 3.0,
            'status'          => RecoveryStatus::COMPLETED->value,
            'attempt_number'  => 1,
        ]);

        $response = $this->actingAs($this->adminA)->patchJson("/api/enrollment-subjects/{$this->enrollmentSubjectA->id}/deactivate");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['enrollment_subject']);
        $this->assertTrue($this->enrollmentSubjectA->fresh()->is_active);
    }

    /**
     * 19. Desactivación rechazada con ReportObservation -> 422 y permanece activo.
     */
    public function test_h12_desactivacion_rechazada_con_report_observation(): void
    {
        ReportObservation::create([
            'enrollment_id'     => $this->enrollmentA->id,
            'period_id'         => $this->period1A->id,
            'teacher_id'        => $this->teacherA->id,
            'course_subject_id' => $this->csA->id,
            'type'              => 'ACADEMIC',
            'observation'       => 'Buen desempeño en la materia',
        ]);

        $response = $this->actingAs($this->adminA)->patchJson("/api/enrollment-subjects/{$this->enrollmentSubjectA->id}/deactivate");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['enrollment_subject']);
        $this->assertTrue($this->enrollmentSubjectA->fresh()->is_active);
    }

    /**
     * 20. Verificación de tenant / authorization: usuario de otra institución no puede desactivar.
     */
    public function test_h12_tenant_authorization_es_aplicado(): void
    {
        $this->enrollmentSubjectA->load('enrollment');
        $policy = new \App\Policies\EnrollmentSubjectPolicy();

        $this->assertTrue($policy->update($this->adminA, $this->enrollmentSubjectA));
        $this->assertFalse($policy->update($this->adminB, $this->enrollmentSubjectA));
        $this->assertTrue($this->enrollmentSubjectA->fresh()->is_active);
    }

    /**
     * 21. EnrollmentService::withdraw() permanece intacto y no es roto por H-12.
     */
    public function test_h12_enrollment_service_withdraw_permanece_intacto(): void
    {
        $service = app(EnrollmentService::class);
        $withdrawn = $service->withdraw($this->enrollmentA);

        $this->assertEquals('WITHDRAWN', $withdrawn->status);
        $this->assertFalse($withdrawn->is_active);
        // Los enrollment subjects del estudiante se mantienen intactos en la base de datos
        $this->assertDatabaseHas('enrollment_subjects', [
            'id'        => $this->enrollmentSubjectA->id,
            'is_active' => true,
        ]);
    }

    /**
     * 22. Año académico cerrado bloquea la desactivación de EnrollmentSubject.
     */
    public function test_h12_ano_academico_closed_bloquea_desactivacion(): void
    {
        $this->yearA->update(['status' => AcademicYearStatus::CLOSED->value]);

        $response = $this->actingAs($this->adminA)->patchJson("/api/enrollment-subjects/{$this->enrollmentSubjectA->id}/deactivate");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['enrollment_subject']);
        $this->assertTrue($this->enrollmentSubjectA->fresh()->is_active);
    }
}
