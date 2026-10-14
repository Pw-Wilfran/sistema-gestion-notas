<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\Institution;
use App\Models\User;
use App\Models\Role;
use App\Models\Student;
use App\Models\Course;
use App\Models\Section;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Area;
use App\Models\Subject;
use App\Models\CourseSubject;
use App\Models\GradingSystem;
use App\Models\GradingScale;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HCertInst02GradesCertificateRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
    }

    /**
     * Helper para renderizar el HTML del certificado usando el servicio real
     * e interceptando los datos entregados a la vista student-grades.blade.php.
     */
    protected function renderCertificateHtml(Enrollment $enrollment): string
    {
        $capturedViewData = null;
        view()->composer('certificates.student-grades', function ($view) use (&$capturedViewData) {
            $capturedViewData = $view->getData();
        });

        $certificateService = app(CertificateService::class);
        $certificateService->generateGradesCertificate($enrollment);

        $this->assertNotNull($capturedViewData, 'La vista certificates.student-grades no fue invocada por el servicio.');

        return view('certificates.student-grades', $capturedViewData)->render();
    }

    /**
     * Helper para crear un entorno académico completo para una institución.
     */
    protected function createAcademicEnvironment(Institution $institution, array $overrides = []): array
    {
        $gradingSystem = GradingSystem::create([
            'institution_id' => $institution->id,
            'name'           => 'Escala General ' . $institution->id,
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $gradingScale = GradingScale::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'name'              => $overrides['scale_name'] ?? 'Alto',
            'abbreviation'      => 'A',
            'min_score'         => 4.0,
            'max_score'         => 4.5,
            'is_passing'        => true,
        ]);

        $academicYear = AcademicYear::create([
            'institution_id'    => $institution->id,
            'grading_system_id' => $gradingSystem->id,
            'year'              => $overrides['year'] ?? 2026,
            'status'            => 'ACTIVE',
            'start_date'        => ($overrides['year'] ?? 2026) . '-02-01',
            'end_date'          => ($overrides['year'] ?? 2026) . '-11-30',
            'is_active'         => true,
        ]);

        $course = Course::create([
            'institution_id' => $institution->id,
            'name'           => $overrides['course_name'] ?? 'Grado Séptimo',
            'level'          => $overrides['course_level'] ?? 7,
            'academic_stage' => $overrides['academic_stage'] ?? 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $section = Section::create([
            'institution_id'   => $institution->id,
            'course_id'        => $course->id,
            'academic_year_id' => $academicYear->id,
            'name'             => $overrides['section_name'] ?? '7-A',
            'shift'            => $overrides['shift'] ?? 'MORNING',
            'capacity'         => 35,
            'is_active'        => true,
        ]);

        $studentUser = User::create([
            'institution_id' => $institution->id,
            'first_name'     => $overrides['first_name'] ?? 'Laura',
            'last_name'      => $overrides['last_name'] ?? 'Pérez',
            'email'          => 'student_' . uniqid() . '@test.edu.co',
            'username'       => 'student_' . uniqid(),
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $student = Student::create([
            'institution_id' => $institution->id,
            'user_id'        => $studentUser->id,
            'document'       => $overrides['document'] ?? '1098765432',
            'is_active'      => true,
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $institution->id,
            'student_id'       => $student->id,
            'section_id'       => $section->id,
            'academic_year_id' => $academicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => ($overrides['year'] ?? 2026) . '-02-01',
            'is_active'        => true,
        ]);

        $area = Area::create([
            'institution_id' => $institution->id,
            'name'           => $overrides['area_name'] ?? 'Matemáticas',
            'is_active'      => true,
        ]);

        $subject = Subject::create([
            'institution_id' => $institution->id,
            'area_id'        => $area->id,
            'name'           => $overrides['subject_name'] ?? 'Álgebra',
            'code'           => 'ALG-7',
            'course_type'    => 'REGULAR',
            'is_active'      => true,
        ]);

        $courseSubject = CourseSubject::create([
            'institution_id' => $institution->id,
            'course_id'      => $course->id,
            'subject_id'     => $subject->id,
            'weekly_hours'   => $overrides['weekly_hours'] ?? 5,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $finalSubjectResult = FinalSubjectResult::create([
            'institution_id'    => $institution->id,
            'enrollment_id'     => $enrollment->id,
            'course_subject_id' => $courseSubject->id,
            'grading_scale_id'  => $gradingScale->id,
            'final_average'     => $overrides['final_average'] ?? 4.30,
            'approval_status'   => 'APPROVED',
            'ranking_position'  => 1,
            'periods_failed'    => 0,
            'is_failed'         => false,
        ]);

        $finalResult = FinalResult::create([
            'institution_id'   => $institution->id,
            'enrollment_id'    => $enrollment->id,
            'grading_scale_id' => $gradingScale->id,
            'final_average'    => $overrides['final_average'] ?? 4.30,
            'final_status'     => ($overrides['is_promoted'] ?? true) ? 'APPROVED' : 'FAILED',
            'ranking_position' => 1,
            'failed_subjects'  => 0,
            'is_promoted'      => $overrides['is_promoted'] ?? true,
        ]);

        return compact(
            'institution',
            'gradingSystem',
            'gradingScale',
            'academicYear',
            'course',
            'section',
            'studentUser',
            'student',
            'enrollment',
            'area',
            'subject',
            'courseSubject',
            'finalSubjectResult',
            'finalResult'
        );
    }

    /**
     * CASO A:
     * Una institución con datos propios (ej. de Nariño) debe conservar sus datos
     * y NO incorporar textos ni afirmaciones institucionales fijas de Juan Tama / Cauca.
     */
    public function test_case_a_institution_with_own_data_does_not_leak_juan_tama_fixed_texts(): void
    {
        $institutionA = Institution::create([
            'name'        => 'Colegio Departamental de Nariño',
            'city'        => 'Pasto',
            'department'  => 'Nariño',
            'district'    => 'Comuna Nueve',
            'address'     => 'Carrera 25 # 14-30',
            'nit'         => '900987654-3',
            'dane_code'   => '152001004321',
            'icfes_code'  => '152345',
            'resolution'  => 'Resolución Departamental 892 de 2021',
            'rector_name' => 'Dra. Carmen Rosero',
            'phone'       => '3129876543',
            'email'       => 'contacto@colfronteranarino.edu.co',
            'is_active'   => true,
        ]);

        $env = $this->createAcademicEnvironment($institutionA, [
            'course_name'    => 'Grado Séptimo',
            'academic_stage' => 'BASIC_SECONDARY',
        ]);

        $html = $this->renderCertificateHtml($env['enrollment']);

        // 1. Debe conservar fielmente todos sus datos propios
        $this->assertStringContainsString('Colegio Departamental de Nariño', $html);
        $this->assertStringContainsString('Pasto', $html);
        $this->assertStringContainsString('Nariño', $html);
        $this->assertStringContainsString('Comuna Nueve', $html);
        $this->assertStringContainsString('Carrera 25 # 14-30', $html);
        $this->assertStringContainsString('900987654-3', $html);
        $this->assertStringContainsString('152001004321', $html);
        $this->assertStringContainsString('152345', $html);
        $this->assertStringContainsString('Resolución Departamental 892 de 2021', $html);
        $this->assertStringContainsString('Dra. Carmen Rosero', $html);

        // 2. NO debe incorporar afirmaciones ni textos fijos de la institución de referencia
        $this->assertStringNotContainsString(
            'Secretaría de Educación del Cauca',
            $html,
            'Defecto detectado: La plantilla quema "Secretaría de Educación del Cauca" para una institución de Nariño.'
        );

        $this->assertStringNotContainsString(
            'Especialidad Agropecuaria e Industrial',
            $html,
            'Defecto detectado: La plantilla quema "Especialidad Agropecuaria e Industrial" en un grado que no la posee.'
        );

        $this->assertStringNotContainsString(
            'Santander de Quilichao',
            $html,
            'Defecto detectado: Se filtró la ciudad Santander de Quilichao en una institución de Pasto.'
        );

        $this->assertStringNotContainsString(
            'Resguardo Indígena de Canoas',
            $html,
            'Defecto detectado: Se filtró el Resguardo de Canoas en una institución de Pasto.'
        );

        $this->assertStringNotContainsString(
            'Vereda Las Vueltas',
            $html,
            'Defecto detectado: Se filtró Vereda Las Vueltas en una institución de Pasto.'
        );
    }

    /**
     * CASO B:
     * Una institución con datos opcionales de ubicación y resolución nulos
     * debe poder generar el certificado sin errores y SIN inyectar ubicaciones ficticias por fallbacks.
     */
    public function test_case_b_institution_with_null_optional_fields_does_not_inject_fallbacks(): void
    {
        $institutionB = Institution::create([
            'name'        => 'Liceo Nuevo Horizonte',
            'city'        => null,
            'department'  => null,
            'district'    => null,
            'address'     => null,
            'nit'         => '800555444-1',
            'dane_code'   => '211001008888',
            'icfes_code'  => null,
            'resolution'  => null,
            'rector_name' => 'Prof. Manuel Estrada',
            'phone'       => null,
            'email'       => null,
            'is_active'   => true,
        ]);

        $env = $this->createAcademicEnvironment($institutionB);

        $html = $this->renderCertificateHtml($env['enrollment']);

        // 1. Debe generar el certificado y mostrar datos básicos existentes
        $this->assertStringContainsString('Liceo Nuevo Horizonte', $html);
        $this->assertStringContainsString('Prof. Manuel Estrada', $html);
        $this->assertStringContainsString('800555444-1', $html);

        // 2. NO debe inyectar ubicaciones ni entidades ficticias mediante fallbacks quemados
        $this->assertStringNotContainsString(
            'Santander de Quilichao',
            $html,
            'Defecto detectado: El fallback ?? "Santander de Quilichao" inyectó un municipio ficticio cuando city es null.'
        );

        $this->assertStringNotContainsString(
            'Resguardo Indígena de Canoas',
            $html,
            'Defecto detectado: El fallback ?? "Resguardo Indígena de Canoas" inyectó un distrito ficticio cuando district es null.'
        );

        $this->assertStringNotContainsString(
            'Vereda Las Vueltas',
            $html,
            'Defecto detectado: El fallback ?? "Vereda Las Vueltas" inyectó una dirección ficticia cuando address es null.'
        );

        $this->assertStringNotContainsString(
            'Secretaría de Educación del Cauca',
            $html,
            'Defecto detectado: Se emitió "Secretaría de Educación del Cauca" para una institución sin departamento configurado.'
        );
    }

    /**
     * CASO C:
     * Una institución sin secretaria registrada en base de datos debe conservar
     * el bloque neutro de firma física, sin inventar nombres ni documentos falsos.
     */
    public function test_case_c_institution_without_secretary_preserves_neutral_signatures(): void
    {
        $institutionC = Institution::create([
            'name'        => 'Instituto Técnico del Valle',
            'city'        => 'Cali',
            'department'  => 'Valle del Cauca',
            'rector_name' => 'Lic. Fernando Ortiz',
            'is_active'   => true,
        ]);

        $env = $this->createAcademicEnvironment($institutionC);

        $html = $this->renderCertificateHtml($env['enrollment']);

        // 1. El bloque de suscripción de Rector debe mostrar el nombre del rector y su cargo
        $this->assertStringContainsString('Lic. Fernando Ortiz', $html);
        $this->assertStringContainsString('Rector(a)', $html);

        // 2. El bloque de secretaria debe conservar el espacio para suscripción legal manual
        $this->assertStringContainsString('Secretaria(o)', $html);

        // 3. No debe inventar nombres ni documentos de secretaria
        $this->assertStringNotContainsString('Secretaria Encargada', $html);
        $this->assertStringNotContainsString('María Pérez', $html);

        // 4. Debe preservar la línea de firma y cédula para suscripción manuscrita
        $this->assertStringContainsString('CC. ____________________', $html);
    }

    /**
     * CASO D:
     * La generación del certificado protege íntegramente los datos académicos oficiales:
     * estudiante, documento, grado, año, asignaturas, intensidad horaria, notas y resultado de promoción.
     */
    public function test_case_d_official_academic_records_remain_intact(): void
    {
        $institutionD = Institution::create([
            'name'        => 'Colegio San Gabriel',
            'city'        => 'Popayán',
            'department'  => 'Cauca',
            'is_active'   => true,
        ]);

        $expectedStudentName = 'Andrés Felipe Morales';
        $expectedDocument = '1061800999';
        $expectedCourse = 'Grado Décimo';
        $expectedYear = 2026;
        $expectedSubject = 'Física Clásica';
        $expectedWeeklyHours = 4;
        $expectedGrade = 4.40;

        $env = $this->createAcademicEnvironment($institutionD, [
            'first_name'     => 'Andrés Felipe',
            'last_name'      => 'Morales',
            'document'       => $expectedDocument,
            'course_name'    => $expectedCourse,
            'course_level'   => 10,
            'academic_stage' => 'TECHNICAL',
            'year'           => $expectedYear,
            'subject_name'   => $expectedSubject,
            'weekly_hours'   => $expectedWeeklyHours,
            'final_average'  => $expectedGrade,
            'scale_name'     => 'Alto',
            'is_promoted'    => true,
        ]);

        $html = $this->renderCertificateHtml($env['enrollment']);

        // 1. Estudiante e identificación legal
        $this->assertStringContainsString(strtoupper($expectedStudentName), strtoupper($html));
        $this->assertStringContainsString($expectedDocument, $html);

        // 2. Grado y año académico
        $this->assertStringContainsString($expectedCourse, $html);
        $this->assertStringContainsString((string) $expectedYear, $html);

        // 3. Asignatura, intensidad horaria semanal y valoración
        $this->assertStringContainsString($expectedSubject, $html);
        $this->assertStringContainsString((string) $expectedWeeklyHours, $html);
        $this->assertStringContainsString('Alto', $html);

        // 4. Resultado final consolidado de promoción (Decreto 1290)
        $this->assertStringContainsString('APROBÓ', $html);
        $this->assertStringNotContainsString('NO APROBÓ', $html);
    }
}
