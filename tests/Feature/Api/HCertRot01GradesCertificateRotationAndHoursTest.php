<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentRotationGroup;
use App\Models\EnrollmentSubject;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Role;
use App\Models\RotationGroup;
use App\Models\RotationGroupSubject;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\CertificateService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HCertRot01GradesCertificateRotationAndHoursTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected GradingSystem $gradingSystem;
    protected GradingScale $scaleBajo;
    protected GradingScale $scaleBasico;
    protected GradingScale $scaleAlto;
    protected GradingScale $scaleSuperior;
    protected AcademicYear $academicYear;
    protected Period $period1;
    protected Period $period2;
    protected Course $course;
    protected Section $section;
    protected User $studentUser;
    protected Student $student;
    protected Enrollment $enrollment;
    protected Area $areaTec;
    protected Area $areaMat;
    protected CourseSubject $csMath;
    protected CourseSubject $csEbanisteria;
    protected CourseSubject $csMetalmecanica;
    protected RotationGroup $rotationGroup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        // 1. Institución con nombre oficial y comercial
        $this->institution = Institution::create([
            'name'          => 'IE Técnica Industrial Quilichao',
            'official_name' => 'Institución Educativa Técnica Industrial de Santander',
            'city'          => 'Santander de Quilichao',
            'department'    => 'Cauca',
            'district'      => 'Zona Centro',
            'address'       => 'Calle 5 # 10-20',
            'nit'           => '891500123-4',
            'dane_code'     => '119698000111',
            'icfes_code'    => '012345',
            'resolution'    => 'Resolución 1234 de 2018',
            'rector_name'   => 'Magister Roberto Gómez',
            'phone'         => '3101234567',
            'email'         => 'rectoria@ieti.edu.co',
            'is_active'     => true,
        ]);

        // 2. Sistema de Calificación y Escalas Institucionales
        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Sistema Decimal 0-5',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'decimal_places' => 1,
            'is_active'      => true,
        ]);

        $this->scaleBajo = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Bajo',
            'abbreviation'      => 'BJ',
            'min_score'         => 0.0,
            'max_score'         => 2.9,
            'order'             => 1,
            'is_passing'        => false,
        ]);

        $this->scaleBasico = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Básico',
            'abbreviation'      => 'BS',
            'min_score'         => 3.0,
            'max_score'         => 3.9,
            'order'             => 2,
            'is_passing'        => true,
        ]);

        $this->scaleAlto = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Alto',
            'abbreviation'      => 'AT',
            'min_score'         => 4.0,
            'max_score'         => 4.5,
            'order'             => 3,
            'is_passing'        => true,
        ]);

        $this->scaleSuperior = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Superior',
            'abbreviation'      => 'SP',
            'min_score'         => 4.6,
            'max_score'         => 5.0,
            'order'             => 4,
            'is_passing'        => true,
        ]);

        // 3. Año Académico y Períodos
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
            'percentage'       => 50,
            'start_date'       => '2026-02-01',
            'end_date'         => '2026-06-15',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        $this->period2 = Period::create([
            'institution_id'   => $this->institution->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => 'Segundo Período',
            'number'           => 2,
            'percentage'       => 50,
            'start_date'       => '2026-06-16',
            'end_date'         => '2026-11-30',
            'status'           => 'ACTIVE',
            'is_active'        => true,
        ]);

        // 4. Curso y Sección
        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado Octavo',
            'level'          => 8,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '8-1',
            'shift'            => 'MORNING',
            'capacity'         => 35,
            'is_active'        => true,
        ]);

        // 5. Estudiante y Matrícula
        $this->studentUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Carlos Andrés',
            'last_name'      => 'Montenegro Paz',
            'email'          => 'carlos.montenegro@ieti.edu.co',
            'username'       => 'cmontenegro',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->studentUser->id,
            'document'       => '1061789000',
            'is_active'      => true,
        ]);

        $this->enrollment = Enrollment::create([
            'institution_id'   => $this->institution->id,
            'student_id'       => $this->student->id,
            'section_id'       => $this->section->id,
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        // 6. Áreas y Asignaturas
        $this->areaMat = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Matemáticas',
            'is_active'      => true,
        ]);

        $this->areaTec = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Tecnología e Informática',
            'is_active'      => true,
        ]);

        // Materia regular: Álgebra (Matemáticas), 4 horas
        $subjMath = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->areaMat->id,
            'name'           => 'Álgebra y Geometría',
            'code'           => 'ALG8',
            'course_type'    => 'REGULAR',
            'is_active'      => true,
        ]);

        $this->csMath = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subjMath->id,
            'weekly_hours'   => 4,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        // Materias rotativas: Ebanistería y Metalmecánica, cada una con weekly_hours = 2
        $subjEba = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->areaTec->id,
            'name'           => 'Ebanistería',
            'code'           => 'EBA8',
            'course_type'    => 'REGULAR',
            'is_active'      => true,
        ]);

        $this->csEbanisteria = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subjEba->id,
            'weekly_hours'   => 2,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $subjMet = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->areaTec->id,
            'name'           => 'Metalmecánica',
            'code'           => 'MET8',
            'course_type'    => 'REGULAR',
            'is_active'      => true,
        ]);

        $this->csMetalmecanica = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $subjMet->id,
            'weekly_hours'   => 2,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        // Grupo de rotación con orden: 1 Ebanistería, 2 Metalmecánica
        $this->rotationGroup = RotationGroup::create([
            'institution_id' => $this->institution->id,
            'section_id'     => $this->section->id,
            'name'           => 'Taller Rotativo 8',
            'is_active'      => true,
        ]);

        RotationGroupSubject::create([
            'rotation_group_id' => $this->rotationGroup->id,
            'course_subject_id' => $this->csEbanisteria->id,
            'rotation_order'    => 1,
            'is_active'         => true,
        ]);

        RotationGroupSubject::create([
            'rotation_group_id' => $this->rotationGroup->id,
            'course_subject_id' => $this->csMetalmecanica->id,
            'rotation_order'    => 2,
            'is_active'         => true,
        ]);

        // Asignar estudiante al grupo de rotación
        EnrollmentRotationGroup::create([
            'enrollment_id'     => $this->enrollment->id,
            'rotation_group_id' => $this->rotationGroup->id,
            'is_active'         => true,
        ]);
    }

    private function renderCertificateHtml(Enrollment $enrollment): string
    {
        $capturedViewData = null;

        view()->composer('certificates.student-grades', function ($view) use (&$capturedViewData) {
            $capturedViewData = $view->getData();
        });

        $service = app(CertificateService::class);
        $service->generateGradesCertificate($enrollment);

        $this->assertNotNull($capturedViewData, 'La vista certificates.student-grades no fue invocada por el servicio.');

        return view('certificates.student-grades', $capturedViewData)->render();
    }

    /**
     * TEST 1: Asignatura regular muestra su nota definitiva, I.H y desempeño institucional según escala.
     */
    public function test_regular_subject_renders_official_grade_weekly_hours_and_institutional_scale(): void
    {
        // Matemáticas: nota 4.2 -> Alto, 4 horas
        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMath->id,
            'grading_scale_id'  => $this->scaleAlto->id,
            'final_average'     => 4.2,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'grading_scale_id' => $this->scaleAlto->id,
            'final_average'    => 4.2,
            'final_status'     => 'APPROVED',
            'is_promoted'      => true,
        ]);

        $html = $this->renderCertificateHtml($this->enrollment);

        $this->assertStringContainsString('Álgebra y Geometría', $html);
        $this->assertStringContainsString('>4<', $html, 'Debe mostrar la I.H de 4 horas');
        $this->assertStringContainsString('4.2 - Alto', $html, 'Debe mostrar la nota definitiva y la escala institucional Alto');
    }

    /**
     * TEST 2: Las materias rotativas aparecen agrupadas en una sola fila ordenada por rotation_order ASC.
     */
    public function test_rotative_subjects_are_grouped_in_single_row_ordered_by_rotation_order(): void
    {
        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMath->id,
            'grading_scale_id'  => $this->scaleBasico->id,
            'final_average'     => 3.8,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        // Inscripciones rotativas por período: P1 = Ebanistería (4.4), P2 = Metalmecánica (4.8)
        EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csEbanisteria->id,
            'period_id'         => $this->period1->id,
            'type'              => 'ROTATION',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csEbanisteria->id,
            'period_id'         => $this->period1->id,
            'subject_average'   => 4.4,
            'approval_status'   => 'APPROVED',
        ]);

        EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMetalmecanica->id,
            'period_id'         => $this->period2->id,
            'type'              => 'ROTATION',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMetalmecanica->id,
            'period_id'         => $this->period2->id,
            'subject_average'   => 4.8,
            'approval_status'   => 'APPROVED',
        ]);

        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'grading_scale_id' => $this->scaleSuperior->id,
            'final_average'    => 4.6,
            'final_status'     => 'APPROVED',
            'is_promoted'      => true,
        ]);

        $html = $this->renderCertificateHtml($this->enrollment);

        // Fila agrupada con nombres en orden rotation_order: Ebanistería, Metalmecánica
        $this->assertStringContainsString('Ebanistería, Metalmecánica', $html);

        // No debe haber filas separadas individuales para Ebanistería ni Metalmecánica
        $this->assertStringNotContainsString('<td>Ebanistería</td>', $html);
        $this->assertStringNotContainsString('<td>Metalmecánica</td>', $html);
    }

    /**
     * TEST 3: La intensidad horaria del bloque rotativo no se suma ni se multiplica (2 horas, no 4 ni 6).
     */
    public function test_rotative_block_hours_are_not_summed_nor_multiplied(): void
    {
        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMath->id,
            'final_average'     => 3.5,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        // FinalSubjectResults individuales para la rotación (cada una con weekly_hours = 2)
        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csEbanisteria->id,
            'final_average'     => 4.0,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMetalmecanica->id,
            'final_average'     => 4.4,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'grading_scale_id' => $this->scaleAlto->id,
            'final_average'    => 4.0,
            'final_status'     => 'APPROVED',
            'is_promoted'      => true,
        ]);

        $html = $this->renderCertificateHtml($this->enrollment);

        // La fila agrupada debe tener I.H = 2 (intensidad del bloque), NUNCA 4 (suma de ambas)
        $this->assertStringContainsString('Ebanistería, Metalmecánica', $html);
        $this->assertStringContainsString('>2<', $html, 'La I.H del bloque rotativo debe ser 2 horas');
    }

    /**
     * TEST 4: Calificación ponderada y escala oficial de la rotación consolidada.
     * P1 50% (4.0), P2 50% (4.4) -> Definitiva = (4.0*50 + 4.4*50) / 100 = 4.2 -> 'Alto'.
     */
    public function test_rotation_consolidated_score_and_institutional_performance_scale(): void
    {
        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMath->id,
            'final_average'     => 4.0,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csEbanisteria->id,
            'period_id'         => $this->period1->id,
            'type'              => 'ROTATION',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csEbanisteria->id,
            'period_id'         => $this->period1->id,
            'subject_average'   => 4.0,
            'approval_status'   => 'APPROVED',
        ]);

        EnrollmentSubject::create([
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMetalmecanica->id,
            'period_id'         => $this->period2->id,
            'type'              => 'ROTATION',
            'status'            => 'ENROLLED',
            'is_active'         => true,
        ]);

        PeriodResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMetalmecanica->id,
            'period_id'         => $this->period2->id,
            'subject_average'   => 4.4,
            'approval_status'   => 'APPROVED',
        ]);

        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'grading_scale_id' => $this->scaleAlto->id,
            'final_average'    => 4.1,
            'final_status'     => 'APPROVED',
            'is_promoted'      => true,
        ]);

        $html = $this->renderCertificateHtml($this->enrollment);

        // La definitiva calculada de la rotación es 4.2, y su escala institucional es 'Alto'
        $this->assertStringContainsString('4.2 - Alto', $html);
    }

    /**
     * TEST 5: Certificado bloqueado con 422 si falta el resultado final consolidado.
     */
    public function test_missing_final_result_blocks_certificate_generation(): void
    {
        $this->assertNull($this->enrollment->finalResult);

        $this->expectException(ValidationException::class);
        $service = app(CertificateService::class);
        $service->generateGradesCertificate($this->enrollment);
    }

    /**
     * TEST 6: Preservación de encabezado institucional y official_name en el párrafo (H-CERT-INST-08).
     */
    public function test_institution_header_and_paragraph_official_name_are_preserved(): void
    {
        FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->csMath->id,
            'final_average'     => 4.0,
            'approval_status'   => 'APPROVED',
            'is_failed'         => false,
        ]);

        FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'grading_scale_id' => $this->scaleAlto->id,
            'final_average'    => 4.0,
            'final_status'     => 'APPROVED',
            'is_promoted'      => true,
        ]);

        $html = $this->renderCertificateHtml($this->enrollment);

        // Encabezado muestra el nombre comercial de la institución
        $this->assertStringContainsString('IE Técnica Industrial Quilichao', $html);

        // El párrafo certificatorio muestra el official_name en mayúsculas
        $this->assertStringContainsString(
            strtoupper('Institución Educativa Técnica Industrial de Santander'),
            strtoupper($html)
        );

        // Comportamiento y disciplina se conserva
        $this->assertStringContainsString('COMPORTAMIENTO Y DISCIPLINA', $html);
        $this->assertStringContainsString('Alto', $html);
    }
}
