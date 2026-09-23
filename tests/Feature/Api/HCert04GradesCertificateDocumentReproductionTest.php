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

class HCert04GradesCertificateDocumentReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected GradingSystem $gradingSystem;
    protected GradingScale $gradingScale;
    protected AcademicYear $academicYear;
    protected Course $course;
    protected Section $section;
    protected User $studentUser;
    protected Student $student;
    protected Enrollment $enrollment;
    protected Area $area;
    protected Subject $subject;
    protected CourseSubject $courseSubject;
    protected FinalSubjectResult $finalSubjectResult;
    protected FinalResult $finalResult;

    protected string $expectedDocument = '1098765432';
    protected string $studentUsername = 'carlos123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->institution = Institution::create([
            'name'        => 'Institución Educativa Canoas',
            'city'        => 'Santander de Quilichao',
            'department'  => 'Cauca',
            'district'    => 'Resguardo Indígena de Canoas',
            'nit'         => '900123456-1',
            'dane_code'   => '123456789012',
            'icfes_code'  => '123456',
            'rector_name' => 'Dr. Roberto Gómez',
            'address'     => 'Vereda Las Vueltas',
            'email'       => 'rectoria@iecanoas.edu.co',
            'phone'       => '3101234567',
            'logo_url'    => null,
            'is_active'   => true,
        ]);

        $this->gradingSystem = GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Escala General',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->gradingScale = GradingScale::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'name'              => 'Alto',
            'abbreviation'      => 'A',
            'min_score'         => 4.0,
            'max_score'         => 4.5,
            'is_passing'        => true,
        ]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->academicYear->id,
            'name'             => '9-1',
            'shift'            => 'MORNING',
            'capacity'         => 30,
            'is_active'        => true,
        ]);

        $this->studentUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Gómez',
            'email'          => 'carlos.gomez@iecanoas.edu.co',
            'username'       => $this->studentUsername,
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->studentUser->id,
            'document'       => $this->expectedDocument,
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

        $this->area = Area::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Ciencias Naturales',
            'is_active'      => true,
        ]);

        $this->subject = Subject::create([
            'institution_id' => $this->institution->id,
            'area_id'        => $this->area->id,
            'name'           => 'Biología',
            'code'           => 'BIO9',
            'course_type'    => 'REGULAR',
            'is_active'      => true,
        ]);

        $this->courseSubject = CourseSubject::create([
            'institution_id' => $this->institution->id,
            'course_id'      => $this->course->id,
            'subject_id'     => $this->subject->id,
            'weekly_hours'   => 4,
            'passing_score'  => 3.0,
            'is_required'    => true,
            'is_active'      => true,
        ]);

        $this->finalSubjectResult = FinalSubjectResult::create([
            'institution_id'    => $this->institution->id,
            'enrollment_id'     => $this->enrollment->id,
            'course_subject_id' => $this->courseSubject->id,
            'grading_scale_id'  => $this->gradingScale->id,
            'final_average'     => 4.20,
            'approval_status'   => 'APPROVED',
            'ranking_position'  => 1,
            'periods_failed'    => 0,
            'is_failed'         => false,
        ]);

        // Exigido por H-CERT-02 para permitir la emisión del certificado de notas
        $this->finalResult = FinalResult::create([
            'institution_id'   => $this->institution->id,
            'enrollment_id'    => $this->enrollment->id,
            'grading_scale_id' => $this->gradingScale->id,
            'final_average'    => 4.20,
            'final_status'     => 'APPROVED',
            'ranking_position' => 1,
            'failed_subjects'  => 0,
            'is_promoted'      => true,
        ]);
    }

    /**
     * Prueba de reproducción para H-CERT-04:
     * Demuestra que el certificado de calificaciones finales se genera a través del flujo real,
     * recibe el objeto Student con su documento legal, pero la plantilla HTML student-grades.blade.php
     * NO incluye dicho número de documento en ninguna parte.
     */
    public function test_grades_certificate_fails_to_include_student_legal_document(): void
    {
        // 1. Confirmar que el estudiante tiene el documento configurado en Student::$document
        //    y que el username no es el documento legal
        $this->assertEquals($this->expectedDocument, $this->student->document);
        $this->assertNotEquals($this->expectedDocument, $this->studentUser->username);

        // 2. Interceptar los datos que el CertificateService real suministra a la vista
        $capturedViewData = null;
        view()->composer('certificates.student-grades', function ($view) use (&$capturedViewData) {
            $capturedViewData = $view->getData();
        });

        // 3. Ejecutar el servicio real CertificateService::generateGradesCertificate()
        $certificateService = app(CertificateService::class);
        $pdf = $certificateService->generateGradesCertificate($this->enrollment);

        // 4. Confirmar que el servicio preparó y cargó los datos correctamente
        $this->assertNotNull($capturedViewData, 'La vista certificates.student-grades no fue invocada.');
        $this->assertSame($this->student->id, $capturedViewData['student']->id);
        $this->assertSame($this->expectedDocument, $capturedViewData['student']->document);

        // 5. Renderizar el HTML de la vista con los datos reales del servicio
        $renderedHtml = view('certificates.student-grades', $capturedViewData)->render();

        // 6. Ejecutar también el endpoint HTTP autenticado como el estudiante
        $response = $this->actingAs($this->studentUser)
            ->get("/api/certificates/grades/{$this->enrollment->id}");
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');

        // 7. Extraer texto del stream PDF de la respuesta HTTP
        $pdfBinary = $response->getContent();
        preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $pdfBinary, $matches);
        $extractedPdfText = '';
        foreach ($matches[1] as $stream) {
            $decompressed = @gzuncompress($stream) ?: @gzinflate($stream);
            if ($decompressed !== false) {
                $extractedPdfText .= $decompressed . ' ';
            }
        }

        // Diagnóstico visual obligatorio en la ejecución de la prueba
        dump([
            'documento_existente_en_bd'      => $this->student->document,
            'documento_disponible_servicio'  => $capturedViewData['student']->document,
            'documento_presente_en_html'     => str_contains($renderedHtml, $this->expectedDocument),
            'documento_presente_en_pdf'      => str_contains($extractedPdfText, $this->expectedDocument),
            'username_no_es_documento'       => ($this->studentUser->username !== $this->expectedDocument),
        ]);

        // ASERCIONES DE REGRESIÓN:
        // El documento debe figurar en el HTML compilado y en el contenido del PDF generado.
        $this->assertStringContainsString(
            $this->expectedDocument,
            $renderedHtml,
            "El certificado de calificaciones finales no incluye el documento '{$this->expectedDocument}' del estudiante en el HTML renderizado."
        );

        $this->assertStringContainsString(
            $this->expectedDocument,
            $extractedPdfText,
            "El texto del PDF generado no contiene el documento '{$this->expectedDocument}'."
        );
    }
}
