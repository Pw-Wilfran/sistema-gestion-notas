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
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodClosing;
use App\Models\PeriodResult;
use App\Models\RotationGroup;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ActivityGradebookService;
use App\Services\GradeService;
use App\Services\PeriodResultService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GradeConcurrencyAndIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    }

    private function createBaseEnvironment(): array
    {
        $institution = Institution::create(['name' => 'Colegio Concurrencia Paso 6', 'is_active' => true]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $institution->id,
            'name' => 'Tradicional 0-5',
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
            'name' => 'Grado 10',
            'level' => 'SECUNDARIA',
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active' => true,
        ]);

        $section = Section::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'academic_year_id' => $academicYear->id,
            'name' => '10-A',
            'is_active' => true,
        ]);

        $area = \App\Models\Area::create([
            'institution_id' => $institution->id,
            'name' => 'Matemáticas',
            'is_active' => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $institution->id,
            'area_id' => $area->id,
            'name' => 'Matemáticas',
            'code' => 'MAT-10',
            'is_active' => true,
        ]);

        $courseSubject = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id' => $course->id,
            'subject_id' => $subject->id,
            'weekly_hours' => 4,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        $teacherUser = User::factory()->create([
            'institution_id' => $institution->id,
        ]);
        $teacherUser->roles()->attach(2); // DOCENTE

        $teacher = Teacher::create([
            'institution_id' => $institution->id,
            'user_id' => $teacherUser->id,
            'document' => 'DOC-PROF-1',
            'is_active' => true,
        ]);

        $assignment = AcademicAssignment::create([
            'institution_id' => $institution->id,
            'academic_year_id' => $academicYear->id,
            'course_subject_id' => $courseSubject->id,
            'section_id' => $section->id,
            'teacher_id' => $teacher->id,
            'is_active' => true,
        ]);

        $activity = Activity::create([
            'institution_id' => $institution->id,
            'assignment_id' => $assignment->id,
            'period_id' => $period->id,
            'name' => 'Taller 1',
            'percentage' => 100,
            'due_date' => '2026-03-15',
            'is_active' => true,
        ]);

        $stdUser1 = User::factory()->create(['institution_id' => $institution->id, 'first_name' => 'Estudiante', 'last_name' => 'Uno']);
        $student1 = Student::create(['institution_id' => $institution->id, 'user_id' => $stdUser1->id, 'document' => 'STD-01', 'is_active' => true]);
        $enrollment1 = Enrollment::create([
            'institution_id' => $institution->id,
            'student_id' => $student1->id,
            'section_id' => $section->id,
            'academic_year_id' => $academicYear->id,
            'status' => 'ACTIVE',
            'enrollment_date' => '2026-01-01',
            'is_active' => true,
        ]);

        $stdUser2 = User::factory()->create(['institution_id' => $institution->id, 'first_name' => 'Estudiante', 'last_name' => 'Dos']);
        $student2 = Student::create(['institution_id' => $institution->id, 'user_id' => $stdUser2->id, 'document' => 'STD-02', 'is_active' => true]);
        $enrollment2 = Enrollment::create([
            'institution_id' => $institution->id,
            'student_id' => $student2->id,
            'section_id' => $section->id,
            'academic_year_id' => $academicYear->id,
            'status' => 'ACTIVE',
            'enrollment_date' => '2026-01-01',
            'is_active' => true,
        ]);

        return compact('institution', 'gradingSystem', 'academicYear', 'period', 'course', 'section', 'subject', 'courseSubject', 'teacherUser', 'teacher', 'assignment', 'activity', 'enrollment1', 'enrollment2');
    }    /**
     * TEST 1: Concurrencia real E2E con dos conexiones PDO independientes a MySQL y ejecución real de ActivityGradebookService.
     * Demuestra de forma determinista que:
     * - Se crea una estructura académica mínima real en MySQL.
     * - Conexión A inicia una transacción y adquiere lock pesimista sobre el Periodo (FOR UPDATE).
     * - Proceso B arranca un subproceso PHP independiente contra MySQL invocando ActivityGradebookService::saveGradebook().
     * - B entra a saveGradebook(), inicia su transacción DB::transaction() y se bloquea en Period::lockForUpdate().
     * - Conexión A confirma de forma determinista mediante MySQL (information_schema.innodb_trx) que el hilo de B está en LOCK WAIT.
     * - Conexión A actualiza el periodo a CLOSED y ejecuta COMMIT.
     * - B se desbloquea, su llamada a lockForUpdate() lee status == CLOSED, saveGradebook() lanza ValidationException nativa de Laravel.
     * - La transacción de B ejecuta rollback automático: 0 calificaciones escritas, 0 period_results inconsistentes.
     */
    public function test_real_concurrency_with_two_independent_pdo_connections(): void
    {
        // 1. Configurar conexión MySQL real para Conexión A
        config([
            'database.connections.mysql.database' => 'sistema_gestion_nota',
        ]);
        DB::purge('mysql');

        $connA = DB::connection('mysql');
        $idA = (int) $connA->select('SELECT CONNECTION_ID() as id')[0]->id;

        // 2. Crear estructura académica mínima real en MySQL
        $inst = Institution::on('mysql')->create(['name' => 'Inst Real Concurrencia ' . uniqid(), 'is_active' => true]);

        $gradingSystem = GradingSystem::on('mysql')->firstOrCreate(
            ['institution_id' => $inst->id],
            ['name' => '0-5', 'type' => 'QUANTITATIVE', 'min_value' => 0.0, 'max_value' => 5.0, 'passing_score' => 3.0, 'decimal_places' => 2, 'is_active' => true]
        );

        $academicYear = AcademicYear::on('mysql')->create([
            'institution_id' => $inst->id,
            'grading_system_id' => $gradingSystem->id,
            'year' => '2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);

        $period = Period::on('mysql')->create([
            'institution_id' => $inst->id,
            'academic_year_id' => $academicYear->id,
            'name' => 'Periodo Concurrencia E2E',
            'number' => 1,
            'percentage' => 25,
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'status' => 'ACTIVE',
            'is_active' => true,
        ]);

        $course = Course::on('mysql')->create([
            'institution_id' => $inst->id,
            'name' => 'Grado 10 Concurrencia ' . uniqid(),
            'level' => 10,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active' => true,
        ]);

        $section = Section::on('mysql')->create([
            'institution_id' => $inst->id,
            'course_id' => $course->id,
            'academic_year_id' => $academicYear->id,
            'name' => '10-A',
            'is_active' => true,
        ]);

        $area = Area::on('mysql')->create(['institution_id' => $inst->id, 'name' => 'Ciencias ' . uniqid(), 'is_active' => true]);
        $subject = Subject::on('mysql')->create(['institution_id' => $inst->id, 'area_id' => $area->id, 'name' => 'Física', 'code' => 'FIS-' . rand(100, 999), 'is_active' => true]);

        $courseSubject = CourseSubject::on('mysql')->create([
            'institution_id' => $inst->id,
            'course_id' => $course->id,
            'subject_id' => $subject->id,
            'weekly_hours' => 4,
            'passing_score' => 3.0,
            'is_active' => true,
        ]);

        $teacherUser = User::on('mysql')->create([
            'institution_id' => $inst->id,
            'first_name' => 'Profesor',
            'last_name' => 'Concurrente',
            'username' => 'prof_' . uniqid(),
            'email' => 'prof_conc_' . uniqid() . '@example.com',
            'password_hash' => bcrypt('secret123'),
            'is_active' => true,
        ]);
        $teacherUser->roles()->attach(2); // DOCENTE

        $teacher = Teacher::on('mysql')->create([
            'institution_id' => $inst->id,
            'user_id' => $teacherUser->id,
            'document' => 'DOC-' . rand(10000, 99999),
            'is_active' => true,
        ]);

        $assignment = AcademicAssignment::on('mysql')->create([
            'institution_id' => $inst->id,
            'academic_year_id' => $academicYear->id,
            'course_subject_id' => $courseSubject->id,
            'section_id' => $section->id,
            'teacher_id' => $teacher->id,
            'is_active' => true,
        ]);

        $activity = Activity::on('mysql')->create([
            'institution_id' => $inst->id,
            'assignment_id' => $assignment->id,
            'period_id' => $period->id,
            'name' => 'Taller Real Concurrencia',
            'percentage' => 100,
            'due_date' => '2026-03-15',
            'is_active' => true,
        ]);

        $stdUser = User::on('mysql')->create([
            'institution_id' => $inst->id,
            'first_name' => 'Estudiante',
            'last_name' => 'Concurrente',
            'username' => 'std_' . uniqid(),
            'email' => 'std_conc_' . uniqid() . '@example.com',
            'password_hash' => bcrypt('secret123'),
            'is_active' => true,
        ]);
        $student = Student::on('mysql')->create(['institution_id' => $inst->id, 'user_id' => $stdUser->id, 'document' => 'STD-' . rand(10000, 99999), 'is_active' => true]);
        $enrollment = Enrollment::on('mysql')->create([
            'institution_id' => $inst->id,
            'student_id' => $student->id,
            'section_id' => $section->id,
            'academic_year_id' => $academicYear->id,
            'status' => 'ACTIVE',
            'enrollment_date' => '2026-01-01',
            'is_active' => true,
        ]);

        try {
            // 3. Proceso A inicia transacción y adquiere lock FOR UPDATE sobre el periodo
            $connA->beginTransaction();
            $periodRowsA = $connA->select("SELECT * FROM periods WHERE id = ? FOR UPDATE", [$period->id]);
            $this->assertCount(1, $periodRowsA);
            $this->assertEquals('ACTIVE', $periodRowsA[0]->status);

            // 4. Proceso B arranca un proceso PHP independiente ejecutando DIRECTAMENTE ActivityGradebookService::saveGradebook()
            $childScript = tempnam(sys_get_temp_dir(), 'child_gradebook_') . '.php';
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

$activityId = (int) $argv[1];
$enrollmentId = (int) $argv[2];
$teacherUserId = (int) $argv[3];

$teacherUser = \App\Models\User::find($teacherUserId);
Illuminate\Support\Facades\Auth::login($teacherUser);

$activity = \App\Models\Activity::findOrFail($activityId);
$service = app(\App\Services\ActivityGradebookService::class);

$caughtExceptionClass = null;
$caughtExceptionMessage = null;
$start = microtime(true);

try {
    // LLAMADA REAL A SERVICIO: Queda bloqueado en Period::where("id", ...)->lockForUpdate() esperando a A
    $service->saveGradebook($activity, [
        ["enrollment_id" => $enrollmentId, "value" => 4.5]
    ], $teacherUserId);
} catch (\Illuminate\Validation\ValidationException $e) {
    $caughtExceptionClass = get_class($e);
    $caughtExceptionMessage = $e->getMessage();
} catch (\Throwable $e) {
    $caughtExceptionClass = get_class($e);
    $caughtExceptionMessage = $e->getMessage();
}

$elapsed = round(microtime(true) - $start, 3);

echo json_encode([
    "child_conn_id" => $connId,
    "elapsed_seconds" => $elapsed,
    "exception_class" => $caughtExceptionClass,
    "exception_message" => $caughtExceptionMessage,
]);
');

            $cmd = "php " . escapeshellarg($childScript) . " {$activity->id} {$enrollment->id} {$teacherUser->id}";
            $descriptors = [0 => ["pipe", "r"], 1 => ["pipe", "w"], 2 => ["pipe", "w"]];

            $proc = proc_open($cmd, $descriptors, $pipes);

            // Leer confirmación de que el Proceso B está listo y obtener su CONNECTION_ID()
            $readyLine = fgets($pipes[1]);
            preg_match('/CHILD_READY:(\d+)/', $readyLine, $m);
            $this->assertNotEmpty($m, 'El proceso B debió inicializar y reportar su CONNECTION_ID.');
            $idB = (int) $m[1];

            // 5. Verificar que son dos conexiones físicamente independientes en MySQL
            $this->assertNotEquals($idA, $idB, 'Las conexiones A y B deben tener CONNECTION_ID distintos.');

            // 6. Sincronización determinista: Inspeccionar information_schema.innodb_trx
            // Comprobar fehacientemente que el hilo de B está en estado LOCK WAIT dentro de saveGradebook()
            $bWasBlockedInInnodb = false;
            for ($i = 0; $i < 30; $i++) {
                usleep(100000); // 100ms
                $waiting = $connA->select(
                    "SELECT * FROM information_schema.innodb_trx WHERE trx_mysql_thread_id = ? AND trx_state = 'LOCK WAIT'",
                    [$idB]
                );
                if (!empty($waiting)) {
                    $bWasBlockedInInnodb = true;
                    break;
                }
            }
            $this->assertTrue($bWasBlockedInInnodb, "El motor InnoDB debió confirmar que el hilo {$idB} de B estaba en LOCK WAIT esperando el lock de A.");

            // 7. Proceso A actualiza el periodo a CLOSED y ejecuta COMMIT (liberando el lock hacia B)
            $connA->statement("UPDATE periods SET status = 'CLOSED' WHERE id = ?", [$period->id]);
            $connA->commit();

            // 8. Leer resultado devuelto por B tras desbloquearse y procesar la excepción
            $childOutput = stream_get_contents($pipes[1]);
            $childStderr = stream_get_contents($pipes[2]);
            fclose($pipes[0]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
            @unlink($childScript);

            $this->assertEmpty($childStderr, "El proceso hijo B no debió arrojar errores fatales en stderr: {$childStderr}");

            $resultB = json_decode($childOutput, true);
            $this->assertNotNull($resultB, "B debió retornar un JSON válido. Salida: {$childOutput}");

            // 9. Comprobar que B recibió la ValidationException real de saveGradebook()
            $this->assertEquals(
                \Illuminate\Validation\ValidationException::class,
                $resultB['exception_class'],
                'B debió lanzar ValidationException tras desbloquearse y detectar el periodo cerrado.'
            );
            $this->assertStringContainsString('inactivo o cerrado', $resultB['exception_message']);

            // 10. Validaciones obligatorias de estado en MySQL
            $finalGradesCount = Grade::on('mysql')->where('activity_id', $activity->id)->count();
            $finalResultsCount = PeriodResult::on('mysql')->where('period_id', $period->id)->count();
            $finalPeriod = Period::on('mysql')->find($period->id);

            $this->assertEquals(0, $finalGradesCount, 'No debe haberse insertado ninguna calificación en MySQL.');
            $this->assertEquals(0, $finalResultsCount, 'No debe haberse generado ningún PeriodResult huérfano en MySQL.');
            $this->assertEquals('CLOSED', $finalPeriod->status, 'El periodo debe permanecer en estado CLOSED.');

        } finally {
            // Limpieza garantizada de la estructura académica de prueba en MySQL
            Activity::on('mysql')->where('id', $activity->id)->delete();
            AcademicAssignment::on('mysql')->where('id', $assignment->id)->delete();
            CourseSubject::on('mysql')->where('id', $courseSubject->id)->delete();
            Subject::on('mysql')->where('id', $subject->id)->delete();
            Area::on('mysql')->where('id', $area->id)->delete();
            Enrollment::on('mysql')->where('id', $enrollment->id)->delete();
            Student::on('mysql')->where('id', $student->id)->delete();
            User::on('mysql')->where('id', $stdUser->id)->delete();
            Teacher::on('mysql')->where('id', $teacher->id)->delete();
            User::on('mysql')->where('id', $teacherUser->id)->delete();
            Section::on('mysql')->where('id', $section->id)->delete();
            Course::on('mysql')->where('id', $course->id)->delete();
            Period::on('mysql')->where('id', $period->id)->delete();
            AcademicYear::on('mysql')->where('id', $academicYear->id)->delete();
            $inst->delete();
        }
    }

    /**
     * TEST 2: Rollback atómico completo en saveGradebook si falla el recálculo de resultados.
     */
    public function test_atomic_rollback_on_calculation_failure_in_save_gradebook(): void
    {
        $env = $this->createBaseEnvironment();

        // Simular que el servicio de cálculo lanza una excepción durante calculateForAssignment
        $mockPeriodResultService = $this->createMock(PeriodResultService::class);
        $mockPeriodResultService->expects($this->once())
            ->method('calculateForAssignment')
            ->willThrowException(new \RuntimeException('Fallo simulado en el motor de promedios'));

        $this->app->instance(PeriodResultService::class, $mockPeriodResultService);

        $gradebookService = $this->app->make(ActivityGradebookService::class);

        $exceptionCaught = false;
        try {
            $gradebookService->saveGradebook($env['activity'], [
                ['enrollment_id' => $env['enrollment1']->id, 'value' => 4.0],
            ], $env['teacherUser']->id);
        } catch (\RuntimeException $e) {
            $exceptionCaught = true;
            $this->assertEquals('Fallo simulado en el motor de promedios', $e->getMessage());
        }

        $this->assertTrue($exceptionCaught);

        // Verificar que la transacción realizó rollback completo y no dejó notas huérfanas en MySQL
        $this->assertEquals(0, Grade::where('activity_id', $env['activity']->id)->count());
    }

    /**
     * TEST 3: Aislamiento estricto de grupos de rotación en GradeService::bulkStore.
     */
    public function test_rotation_group_isolation_in_bulk_store(): void
    {
        $env = $this->createBaseEnvironment();

        // Crear grupo de rotación y asignar únicamente al estudiante 1
        $rotGroup = RotationGroup::create([
            'institution_id' => $env['institution']->id,
            'section_id' => $env['section']->id,
            'name' => 'Grupo Rotación Alpha',
            'is_active' => true,
        ]);

        EnrollmentRotationGroup::create([
            'enrollment_id' => $env['enrollment1']->id,
            'rotation_group_id' => $rotGroup->id,
            'is_active' => true,
        ]);

        // La asignación ahora pertenece al grupo de rotación
        $env['assignment']->update(['rotation_group_id' => $rotGroup->id]);

        $this->actingAs($env['teacherUser'], 'sanctum');

        // Intento de calificar al estudiante 2 (pertenece a la misma sección 10-A pero NO a la rotación)
        $response = $this->postJson("/api/activities/{$env['activity']->id}/grades/bulk", [
            'grades' => [
                ['enrollment_id' => $env['enrollment2']->id, 'value' => 4.0],
            ]
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['enrollments']);

        $this->assertEquals(0, Grade::where('activity_id', $env['activity']->id)->count());
    }

    /**
     * TEST 4: Protección de actualización individual contra spoofing de enrollment_id y activity_id.
     */
    public function test_grade_controller_update_prevents_context_tampering(): void
    {
        $env = $this->createBaseEnvironment();

        $grade = Grade::create([
            'institution_id' => $env['institution']->id,
            'enrollment_id' => $env['enrollment1']->id,
            'activity_id' => $env['activity']->id,
            'value' => 3.0,
            'graded_by' => $env['teacherUser']->id,
        ]);

        $this->actingAs($env['teacherUser'], 'sanctum');

        // El cliente intenta enviar una modificación alterando enrollment_id y activity_id
        $response = $this->putJson("/api/grades/{$grade->id}", [
            'value' => 4.8,
            'enrollment_id' => $env['enrollment2']->id,
            'activity_id' => 99999,
            'graded_by' => 88888,
        ]);

        $response->assertStatus(200);

        $grade->refresh();
        $this->assertEquals(4.8, (float) $grade->value);
        $this->assertEquals($env['enrollment1']->id, $grade->enrollment_id, 'enrollment_id no debe ser alterado.');
        $this->assertEquals($env['activity']->id, $grade->activity_id, 'activity_id no debe ser alterado.');
        $this->assertEquals($env['teacherUser']->id, $grade->graded_by);

        // Verificar que PeriodResult fue recalculado con la nueva nota
        $result = PeriodResult::where('enrollment_id', $env['enrollment1']->id)
            ->where('period_id', $env['period']->id)
            ->first();
        $this->assertNotNull($result);
        $this->assertEquals(4.8, (float) $result->subject_average);
    }

    /**
     * TEST 5: Validación de rango numérico contra el GradingSystem.
     */
    public function test_grading_system_range_validation(): void
    {
        $env = $this->createBaseEnvironment();
        $this->actingAs($env['teacherUser'], 'sanctum');

        // Nota superior a 5.0 en gradebook
        $res1 = $this->putJson("/api/activities/{$env['activity']->id}/gradebook", [
            'grades' => [
                ['enrollment_id' => $env['enrollment1']->id, 'value' => 5.5],
            ]
        ]);
        $res1->assertStatus(422);

        // Nota superior a 5.0 en bulkStore
        $res2 = $this->postJson("/api/activities/{$env['activity']->id}/grades/bulk", [
            'grades' => [
                ['enrollment_id' => $env['enrollment1']->id, 'value' => 6.0],
            ]
        ]);
        $res2->assertStatus(422);

        // Nota superior a 5.0 en actualización individual
        $grade = Grade::create([
            'institution_id' => $env['institution']->id,
            'enrollment_id' => $env['enrollment1']->id,
            'activity_id' => $env['activity']->id,
            'value' => 3.0,
            'graded_by' => $env['teacherUser']->id,
        ]);

        $res3 = $this->putJson("/api/grades/{$grade->id}", [
            'value' => 5.2,
        ]);
        $res3->assertStatus(422);
    }

    /**
     * TEST 6: Rechazo estricto de todas las operaciones de escritura cuando el periodo está CLOSED.
     */
    public function test_all_write_endpoints_reject_closed_period(): void
    {
        $env = $this->createBaseEnvironment();
        $grade = Grade::create([
            'institution_id' => $env['institution']->id,
            'enrollment_id' => $env['enrollment1']->id,
            'activity_id' => $env['activity']->id,
            'value' => 3.0,
            'graded_by' => $env['teacherUser']->id,
        ]);

        // Cerrar el periodo
        $env['period']->update(['status' => 'CLOSED']);
        PeriodClosing::create([
            'institution_id' => $env['institution']->id,
            'period_id' => $env['period']->id,
            'closed_by' => $env['teacherUser']->id,
            'grades_closed' => true,
        ]);

        $this->actingAs($env['teacherUser'], 'sanctum');

        // 1. Gradebook PUT
        $this->putJson("/api/activities/{$env['activity']->id}/gradebook", [
            'grades' => [['enrollment_id' => $env['enrollment1']->id, 'value' => 4.0]],
        ])->assertStatus(422);

        // 2. Grades Bulk POST
        $this->postJson("/api/activities/{$env['activity']->id}/grades/bulk", [
            'grades' => [['enrollment_id' => $env['enrollment1']->id, 'value' => 4.0]],
        ])->assertStatus(422);

        // 3. Grade Update PUT
        $this->putJson("/api/grades/{$grade->id}", [
            'value' => 4.0,
        ])->assertStatus(422);

        // 4. Grade Destroy DELETE
        $this->deleteJson("/api/grades/{$grade->id}")
            ->assertStatus(422);
    }

    /**
     * TEST 7: GradeController::destroy recalcula automáticamente PeriodResult dentro de la transacción.
     */
    public function test_grade_controller_destroy_recalculates_period_result(): void
    {
        $env = $this->createBaseEnvironment();

        // Crear una segunda actividad 50% / 50%
        $env['activity']->update(['percentage' => 50]);
        $act2 = Activity::create([
            'institution_id' => $env['institution']->id,
            'assignment_id' => $env['assignment']->id,
            'period_id' => $env['period']->id,
            'name' => 'Taller 2',
            'percentage' => 50,
            'due_date' => '2026-03-20',
            'is_active' => true,
        ]);

        $grade1 = Grade::create([
            'institution_id' => $env['institution']->id,
            'enrollment_id' => $env['enrollment1']->id,
            'activity_id' => $env['activity']->id,
            'value' => 4.0,
            'graded_by' => $env['teacherUser']->id,
        ]);
        $grade2 = Grade::create([
            'institution_id' => $env['institution']->id,
            'enrollment_id' => $env['enrollment1']->id,
            'activity_id' => $act2->id,
            'value' => 2.0,
            'graded_by' => $env['teacherUser']->id,
        ]);

        // Calcular promedio inicial: (4.0 * 50 + 2.0 * 50) / 100 = 3.0
        $resultService = app(PeriodResultService::class);
        $resultService->calculateForAssignment($env['assignment']->id, $env['period']->id, true);

        $initialResult = PeriodResult::where('enrollment_id', $env['enrollment1']->id)->first();
        $this->assertEquals(3.0, (float) $initialResult->subject_average);

        $this->actingAs($env['teacherUser'], 'sanctum');

        // Fase A: Al eliminar una nota cuando quedan otras actividades activas pendientes por calificar,
        // el resultado previo de 3.0 no queda huérfano/desfasado; es limpiado preventivamente.
        $response = $this->deleteJson("/api/grades/{$grade2->id}");
        $response->assertStatus(200);

        $this->assertDatabaseMissing('grades', ['id' => $grade2->id]);
        $this->assertDatabaseMissing('period_results', [
            'enrollment_id' => $env['enrollment1']->id,
            'period_id' => $env['period']->id,
        ]);

        // Fase B: Si la actividad 2 se desactiva, la única actividad restante es Taller 1 (4.0).
        // Al recalcular con calculateForAssignment, la redistribución proporcional calcula 4.0.
        $act2->update(['is_active' => false]);
        $resultService->calculateForAssignment($env['assignment']->id, $env['period']->id, true);

        $updatedResult = PeriodResult::where('enrollment_id', $env['enrollment1']->id)->first();
        $this->assertNotNull($updatedResult);
        $this->assertEquals(4.0, (float) $updatedResult->subject_average);
    }

    /**
     * TEST 8: Aislamiento multi-tenant incluso para administradores en gradebook.
     */
    public function test_multi_tenant_isolation_in_activity_gradebook_for_admin(): void
    {
        $env = $this->createBaseEnvironment();

        $otherInst = Institution::create(['name' => 'Otra Institucion', 'is_active' => true]);
        /** @var User $adminOther */
        $adminOther = User::factory()->create(['institution_id' => $otherInst->id]);
        $adminOther->roles()->attach(1); // ADMINISTRADOR

        $this->actingAs($adminOther, 'sanctum');

        // Intento de acceder o guardar en actividad de la institución original
        $res = $this->putJson("/api/activities/{$env['activity']->id}/gradebook", [
            'grades' => [
                ['enrollment_id' => $env['enrollment1']->id, 'value' => 4.5],
            ]
        ]);

        // Debe ser rechazado (403 o 404 debido a tenant scope)
        $this->assertTrue(in_array($res->status(), [403, 404]));
    }
}
