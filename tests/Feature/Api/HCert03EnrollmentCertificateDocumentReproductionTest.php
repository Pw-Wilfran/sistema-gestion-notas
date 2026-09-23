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
use Illuminate\Foundation\Testing\RefreshDatabase;

class HCert03EnrollmentCertificateDocumentReproductionTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected AcademicYear $academicYear;
    protected Course $course;
    protected Section $section;
    protected User $studentUser;
    protected Student $student;
    protected Enrollment $enrollment;
    protected string $knownDocument = '1098765432';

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

        $gradingSystem = \App\Models\GradingSystem::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Escala General',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $gradingSystem->id,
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
            'username'       => 'carlos123',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->studentUser->id,
            'document'       => $this->knownDocument,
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
    }

    /**
     * Regresión H-CERT-03:
     * El certificado de matrícula debe incluir el número de documento de identidad del estudiante ($student->document).
     */
    public function test_enrollment_certificate_must_contain_student_document_number(): void
    {
        // 1. Confirmar que el estudiante tiene el documento configurado en su modelo Student
        $this->assertEquals($this->knownDocument, $this->student->document);

        // 2. Autenticarse como el estudiante y solicitar el certificado de matrícula vía HTTP
        $response = $this->actingAs($this->studentUser)
            ->get("/api/certificates/enrollment/{$this->enrollment->id}");

        // 3. Comprobar que la respuesta sea exitosa (HTTP 200) y de tipo PDF
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');

        // 4. Inspeccionar el contenido generado por la vista del certificado de matrícula
        $this->enrollment->load([
            'student.user',
            'section.course',
            'academicYear.institution',
        ]);

        $viewData = [
            'enrollment'  => $this->enrollment,
            'student'     => $this->enrollment->student,
            'course'      => $this->enrollment->section->course,
            'section'     => $this->enrollment->section,
            'year'        => $this->enrollment->academicYear,
            'institution' => $this->institution,
            'logoBase64'  => null,
            'date'        => now(),
        ];

        $renderedHtml = view('certificates.student-enrollment', $viewData)->render();

        // Extraer texto de los streams del PDF devuelto por la respuesta HTTP
        $pdfBinary = $response->getContent();
        preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $pdfBinary, $matches);
        $extractedPdfText = '';
        foreach ($matches[1] as $stream) {
            $decompressed = @gzuncompress($stream) ?: @gzinflate($stream);
            if ($decompressed !== false) {
                $extractedPdfText .= $decompressed . ' ';
            }
        }

        // Diagnóstico visual en la ejecución de la prueba
        dump([
            'student_id'             => $this->student->id,
            'student_document'       => $this->student->document,
            'html_contains_document' => str_contains($renderedHtml, $this->knownDocument),
            'pdf_contains_document'  => str_contains($extractedPdfText, $this->knownDocument),
        ]);

        // ASERCIONES DE REGRESIÓN:
        // El documento debe figurar en el HTML compilado y en el contenido del PDF generado.
        $this->assertStringContainsString(
            $this->knownDocument,
            $renderedHtml,
            "El certificado de matrícula no incluye el documento '{$this->knownDocument}' del estudiante en el HTML renderizado."
        );

        $this->assertStringContainsString(
            $this->knownDocument,
            $extractedPdfText,
            "El texto del PDF generado no contiene el documento '{$this->knownDocument}'."
        );
    }
}
