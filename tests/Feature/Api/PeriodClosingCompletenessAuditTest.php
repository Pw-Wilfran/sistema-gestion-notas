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
use App\Models\AcademicAssignment;
use App\Models\Activity;
use App\Models\Grade;
use App\Models\Teacher;
use App\Services\PeriodClosingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

class PeriodClosingCompletenessAuditTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected AcademicYear $academicYear;
    protected Period $period;
    protected Course $course;
    protected Section $section;
    protected Teacher $teacher;
    protected User $teacherUser;
    protected GradingSystem $gradingSystem;
    protected CourseSubject $csMath;
    protected CourseSubject $csSpanish;
    protected CourseSubject $csScience;
    protected AcademicAssignment $assignMath;
    protected AcademicAssignment $assignSpanish;
    protected Enrollment $enrollmentA;
    protected Enrollment $enrollmentB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'      => 'Colegio Test Cierre',
            'city'      => 'Santander de Quilichao',
            'is_active' => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Escala Cuantitativa',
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

        $this->period = Period::create([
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
            'name'           => 'Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9A',
            'shift'            => 'MORNING',
            'is_active'        => true,
        ]);

        $area = Area::create(['institution_id' => $this->institution->id, 'name' => 'General', 'is_active' => true]);

        // 3 materias en el plan de estudios del grado (CourseSubject)
        $subMath = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $area->id, 'name' => 'Matemáticas', 'code' => 'MAT9', 'is_active' => true]);
        $subSpanish = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $area->id, 'name' => 'Español', 'code' => 'ESP9', 'is_active' => true]);
        $subScience = Subject::create(['institution_id' => $this->institution->id, 'area_id' => $area->id, 'name' => 'Ciencias', 'code' => 'CIE9', 'is_active' => true]);

        $this->csMath = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subMath->id, 'is_active' => true]);
        $this->csSpanish = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subSpanish->id, 'is_active' => true]);
        $this->csScience = CourseSubject::create(['institution_id' => $this->institution->id, 'course_id' => $this->course->id, 'subject_id' => $subScience->id, 'is_active' => true]);

        // Docente
        $this->teacherUser = User::factory()->create(['institution_id' => $this->institution->id, 'is_active' => true]);
        $this->teacher = Teacher::create(['institution_id' => $this->institution->id, 'user_id' => $this->teacherUser->id, 'document' => '98765432', 'is_active' => true]);

        // Solo 2 materias tienen asignación académica (Matemáticas y Español). Ciencias NO tiene asignación académica.
        $this->assignMath = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $this->csMath->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'is_active'        => true,
        ]);

        $this->assignSpanish = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'course_subject_id'=> $this->csSpanish->id,
            'section_id'       => $this->section->id,
            'teacher_id'       => $this->teacher->id,
            'is_active'        => true,
        ]);

        // 2 Estudiantes matriculados activos
        $uA = User::factory()->create(['institution_id' => $this->institution->id]);
        $stA = Student::create(['institution_id' => $this->institution->id, 'user_id' => $uA->id, 'document' => '1001']);
        $this->enrollmentA = Enrollment::create(['institution_id' => $this->institution->id, 'student_id' => $stA->id, 'section_id' => $this->section->id, 'academic_year_id' => $this->academicYear->id, 'status' => 'ACTIVE', 'enrollment_date' => '2026-02-01', 'is_active' => true]);

        $uB = User::factory()->create(['institution_id' => $this->institution->id]);
        $stB = Student::create(['institution_id' => $this->institution->id, 'user_id' => $uB->id, 'document' => '1002']);
        $this->enrollmentB = Enrollment::create(['institution_id' => $this->institution->id, 'student_id' => $stB->id, 'section_id' => $this->section->id, 'academic_year_id' => $this->academicYear->id, 'status' => 'ACTIVE', 'enrollment_date' => '2026-02-01', 'is_active' => true]);
    }

    /**
     * Prueba 1: Si una actividad EXISTE pero a un estudiante le falta nota,
     * PeriodClosingService SÍ bloquea el cierre con ValidationException.
     */
    public function test_closing_fails_when_existing_activity_is_missing_a_grade(): void
    {
        $actMath = Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $this->assignMath->id,
            'period_id'      => $this->period->id,
            'name'           => 'Taller 1',
            'percentage'     => 100,
            'is_active'      => true,
        ]);

        // Solo se califica a estudiante A, estudiante B queda sin nota
        Grade::create(['institution_id' => $this->institution->id, 'enrollment_id' => $this->enrollmentA->id, 'activity_id' => $actMath->id, 'value' => 4.0, 'graded_by' => $this->teacherUser->id]);

        $service = app(PeriodClosingService::class);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('no tiene nota para la actividad');

        $service->close($this->period->id, $this->teacherUser->id);
    }

    /**
     * Prueba 2: ¿Puede cerrarse un período si una asignación NO tiene ninguna actividad creada?
     * Se califica Matemáticas al 100%, pero en Español el docente nunca creó actividades (0 actividades).
     */
    public function test_closing_succeeds_even_when_an_assignment_has_zero_activities(): void
    {
        // Matemáticas tiene su actividad al 100% y todos los estudiantes calificados
        $actMath = Activity::create([
            'institution_id' => $this->institution->id,
            'assignment_id'  => $this->assignMath->id,
            'period_id'      => $this->period->id,
            'name'           => 'Examen Final Matemáticas',
            'percentage'     => 100,
            'is_active'      => true,
        ]);
        Grade::create(['institution_id' => $this->institution->id, 'enrollment_id' => $this->enrollmentA->id, 'activity_id' => $actMath->id, 'value' => 4.0, 'graded_by' => $this->teacherUser->id]);
        Grade::create(['institution_id' => $this->institution->id, 'enrollment_id' => $this->enrollmentB->id, 'activity_id' => $actMath->id, 'value' => 3.5, 'graded_by' => $this->teacherUser->id]);

        // Español (assignSpanish) tiene CERO actividades creadas
        $this->assertEquals(0, Activity::where('assignment_id', $this->assignSpanish->id)->count());

        // Ciencias ni siquiera tiene asignación académica
        $this->assertEquals(0, AcademicAssignment::where('course_subject_id', $this->csScience->id)->count());

        $service = app(PeriodClosingService::class);

        // ¡EJECUTAR CIERRE!
        $result = $service->close($this->period->id, $this->teacherUser->id);

        // 1. El período efectivamente se cierra como CLOSED
        $this->assertEquals('CLOSED', $this->period->fresh()->status);
        $this->assertNotNull($result['period_closing']);

        // 2. Comprobar cuántos PeriodResult se generaron:
        // Solo se generaron 2 PeriodResult (ambos de Matemáticas).
        // En Español y Ciencias NO se generó NINGÚN PeriodResult para ningún estudiante.
        $this->assertEquals(2, PeriodResult::where('period_id', $this->period->id)->count());
        $this->assertEquals(0, PeriodResult::where('period_id', $this->period->id)->where('course_subject_id', $this->csSpanish->id)->count());
        $this->assertEquals(0, PeriodResult::where('period_id', $this->period->id)->where('course_subject_id', $this->csScience->id)->count());

        // 3. Resultado de los estudiantes:
        // Los estudiantes activos terminaron con solo 1 materia calificada en el período cerrado,
        // a pesar de que el plan de estudios del grado tiene 3 materias obligatorias configuradas.
        $this->assertEquals(1, PeriodResult::where('enrollment_id', $this->enrollmentA->id)->where('period_id', $this->period->id)->count());
    }
}
