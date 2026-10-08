<?php

namespace Tests\Feature\Api;

use App\Enums\AcademicStage;
use App\Enums\SectionShift;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AcademicAssignmentService;
use App\Services\EnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * TEST DE REGRESIÓN Y HARDENING - HALLAZGO H-AÑO-03
 *
 * Objetivo: Validar que AcademicAssignment::getEnrollments() y getStudentsCount()
 * aíslan estrictamente las matrículas por academic_year_id como defensa en profundidad,
 * impidiendo que cualquier inconsistencia forzada en base de datos sea devuelta o contabilizada.
 */
class HAno03AcademicAssignmentAcademicYearIsolationReproductionTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private AcademicYear $year2026;
    private AcademicYear $year2027;
    private Course $course;
    private Section $section2026;
    private Section $section2027;
    private Teacher $teacher;
    private CourseSubject $courseSubject;
    private AcademicAssignment $assignment2026;
    private Student $student2026;
    private Student $student2027;
    private Enrollment $enrollment2026;
    private Enrollment $enrollment2027;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        $this->institution = Institution::create([
            'name'      => 'Institución H-AÑO-03 Audit',
            'is_active' => true,
        ]);

        $gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Cuantitativo Test',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->year2026 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-15',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $this->year2027 = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => 2027,
            'status'            => 'INACTIVE',
            'start_date'        => '2027-01-15',
            'end_date'          => '2027-11-30',
            'is_active'         => false,
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Décimo',
            'level'          => 10,
            'academic_stage' => AcademicStage::ACADEMIC,
            'is_active'      => true,
        ]);

        // Dos secciones DIFERENTES e independientes para cada año (gracias a H-AÑO-01)
        $this->section2026 = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->year2026->id,
            'name'             => '10-A',
            'classroom'        => 'Aula 101',
            'capacity'         => 35,
            'shift'            => SectionShift::MORNING,
            'is_active'        => true,
        ]);

        $this->section2027 = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->year2027->id,
            'name'             => '10-A',
            'classroom'        => 'Aula 101',
            'capacity'         => 35,
            'shift'            => SectionShift::MORNING,
            'is_active'        => true,
        ]);

        $teacherUser = User::factory()->create(['institution_id' => $this->institution->id]);
        $this->teacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $teacherUser->id,
            'document'       => '99887766',
            'is_active'      => true,
        ]);

        $area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Matemáticas',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $area->id,
            'name'           => 'Álgebra',
            'code'           => 'ALG10',
            'is_active'      => true,
        ]);

        $this->courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => 4,
            'is_active'      => true,
        ]);

        $this->assignment2026 = AcademicAssignment::create([
            'institution_id'   => $this->institution->id,
            'teacher_id'       => $this->teacher->id,
            'course_subject_id'=> $this->courseSubject->id,
            'academic_year_id' => $this->year2026->id,
            'section_id'       => $this->section2026->id,
            'is_active'        => true,
        ]);

        $studentUser1 = User::factory()->create(['institution_id' => $this->institution->id]);
        $this->student2026 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser1->id,
            'document'       => '1000000001',
            'is_active'      => true,
        ]);

        $this->enrollment2026 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student2026->id,
            'section_id'       => $this->section2026->id,
            'academic_year_id' => $this->year2026->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        $studentUser2 = User::factory()->create(['institution_id' => $this->institution->id]);
        $this->student2027 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser2->id,
            'document'       => '1000000002',
            'is_active'      => true,
        ]);

        $this->enrollment2027 = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student2027->id,
            'section_id'       => $this->section2027->id,
            'academic_year_id' => $this->year2027->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2027-02-01',
            'is_active'        => true,
        ]);
    }

    /**
     * ESCENARIO 1: Datos válidos del flujo normal del sistema.
     *
     * Demuestra que con datos válidos (donde cada sección pertenece a su año correspondiente),
     * una asignación de 2026 NO mezcla estudiantes de 2027.
     */
    public function test_valid_data_does_not_mix_students_across_academic_years(): void
    {
        $enrollments = $this->assignment2026->getEnrollments();
        $count = $this->assignment2026->getStudentsCount();

        // Debe retornar únicamente la matrícula de 2026
        $this->assertCount(1, $enrollments);
        $this->assertEquals($this->enrollment2026->id, $enrollments->first()->id);
        $this->assertEquals($this->year2026->id, $enrollments->first()->academic_year_id);

        // getStudentsCount() coincide exactamente
        $this->assertEquals(1, $count);

        // No incluye a la matrícula de 2027
        $this->assertFalse($enrollments->contains('id', $this->enrollment2027->id));
    }

    /**
     * ESCENARIO 2: Integridad del dominio en servicios de la aplicación.
     *
     * Demuestra que las capas de servicio (EnrollmentService y AcademicAssignmentService)
     * impiden activamente crear relaciones inconsistentes entre section y academic_year.
     */
    public function test_application_services_prevent_creating_mismatched_section_and_year(): void
    {
        $enrollmentService = app(EnrollmentService::class);
        $assignmentService = app(AcademicAssignmentService::class);

        $studentUser3 = User::factory()->create(['institution_id' => $this->institution->id]);
        $student3 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser3->id,
            'document'       => '1000000003',
            'is_active'      => true,
        ]);

        // 1. EnrollmentService rechaza matrícula si section_id no pertenece a academic_year_id
        try {
            $enrollmentService->create([
                'student_id'      => $student3->id,
                'section_id'      => $this->section2027->id, // Mismatch: sección es de 2027
                'enrollment_date' => '2026-02-01',
            ], $this->year2026);
            $this->fail('Se esperaba ValidationException en EnrollmentService.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('section_id', $e->errors());
            $this->assertEquals('La sección no pertenece al año académico seleccionado.', $e->errors()['section_id'][0]);
        }

        // 2. AcademicAssignmentService rechaza asignación si section_id no pertenece a academic_year_id
        try {
            $assignmentService->create([
                'teacher_id'        => $this->teacher->id,
                'course_subject_id' => $this->courseSubject->id,
                'academic_year_id'  => $this->year2026->id,
                'section_id'        => $this->section2027->id, // Mismatch: sección es de 2027
            ], $this->institution->id);
            $this->fail('Se esperaba ValidationException en AcademicAssignmentService.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('section_id', $e->errors());
            $this->assertEquals('La sección no pertenece al año académico seleccionado.', $e->errors()['section_id'][0]);
        }
    }

    /**
     * ESCENARIO 3: Inconsistencia forzada a nivel de base de datos directa (DEFENSA EN PROFUNDIDAD).
     *
     * Demuestra que con el hardening de H-AÑO-03, si existiera una matrícula inconsistente
     * creada directamente en base de datos con section_id de 2026 pero academic_year_id de 2027:
     * - getEnrollments() NO la incluye (retorna únicamente las matrículas del año 2026).
     * - getStudentsCount() NO la cuenta (retorna 1 en vez de 2).
     */
    public function test_forced_inconsistent_data_is_blocked_by_defense_in_depth(): void
    {
        $studentUser4 = User::factory()->create(['institution_id' => $this->institution->id]);
        $student4 = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $studentUser4->id,
            'document'       => '1000000004',
            'is_active'      => true,
        ]);

        // Inconsistencia forzada directamente en BD:
        // section_id es de 2026, pero academic_year_id es de 2027
        $corruptEnrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $student4->id,
            'section_id'       => $this->section2026->id, // Pertenece a 2026
            'academic_year_id' => $this->year2027->id,     // Pero tiene año 2027
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2027-02-01',
            'is_active'        => true,
        ]);

        // Consulta de AcademicAssignment::getEnrollments() para la asignación de 2026
        $enrollments = $this->assignment2026->getEnrollments();
        $count = $this->assignment2026->getStudentsCount();

        // Con el hardening implementado:
        // getEnrollments() NO incluye la matrícula inconsistente (aislamiento garantizado)
        $this->assertCount(1, $enrollments);
        $this->assertEquals($this->enrollment2026->id, $enrollments->first()->id);
        $this->assertEquals($this->year2026->id, $enrollments->first()->academic_year_id);
        $this->assertFalse($enrollments->contains('id', $corruptEnrollment->id));

        // getStudentsCount() NO cuenta la matrícula inconsistente
        $this->assertEquals(1, $count);
    }
}
