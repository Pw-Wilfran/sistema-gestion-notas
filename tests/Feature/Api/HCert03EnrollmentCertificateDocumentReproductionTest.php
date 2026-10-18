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

    /**
     * Prueba H-CERT-MATRÍCULA-ESPACIOS-01:
     * Verifica la presencia de los espacios manuales para la cédula del rector,
     * el horario y la intensidad horaria semanal, jornada y fecha en español.
     */
    public function test_enrollment_certificate_contains_manual_lines_and_spanish_date(): void
    {
        $response = $this->actingAs($this->studentUser)
            ->get("/api/certificates/enrollment/{$this->enrollment->id}");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');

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

        // 1. Párrafo inicial con nombre del rector y espacio manual para la cédula
        $this->assertStringContainsString('El suscrito rector de Institución Educativa Canoas', $renderedHtml);
        $this->assertStringContainsString('DR. ROBERTO GÓMEZ', $renderedHtml);
        $this->assertStringContainsString('identificado con cédula de ciudadanía número __________________________', $renderedHtml);
        $this->assertStringContainsString('CERTIFICA:', $renderedHtml);

        // 2. Datos reales del estudiante y matrícula
        $this->assertStringContainsString('Carlos Gómez', $renderedHtml);
        $this->assertStringContainsString('1098765432', $renderedHtml);
        $this->assertStringContainsString('Grado Noveno', $renderedHtml);
        $this->assertStringContainsString('9-1', $renderedHtml);
        $this->assertStringContainsString('Educación Básica Secundaria', $renderedHtml);
        $this->assertStringContainsString('2026', $renderedHtml);

        // 3. Líneas manuales para horario e intensidad horaria semanal (sin datos fijos inventados)
        $this->assertStringContainsString('Horario:</strong> __________________________________________________', $renderedHtml);
        $this->assertStringContainsString('Intensidad horaria semanal:</strong> __________ horas.', $renderedHtml);
        $this->assertStringNotContainsString('7:30', $renderedHtml);
        $this->assertStringNotContainsString('46 horas', $renderedHtml);

        // 4. Expedición con lugar real y fecha en español
        $this->assertStringContainsString('Santander de Quilichao, Cauca', $renderedHtml);
        $spanishMonth = now()->locale('es')->translatedFormat('F');
        $this->assertStringContainsString("días del mes de <strong>{$spanishMonth}</strong> del año <strong>" . now()->year . '</strong>', $renderedHtml);

        // 5. Firma con nombre y cargo sin duplicar la cédula
        $this->assertStringContainsString('Dr. Roberto Gómez', $renderedHtml);
        $this->assertStringContainsString('Rector(a)', $renderedHtml);

        // 6. Verificar que el PDF quepa exactamente en 1 página
        $pdfBinary = $response->getContent();
        $pageCount = preg_match_all('/\/Type\s*\/Page[^s]/', $pdfBinary, $pageMatches);
        $this->assertEquals(1, $pageCount, 'El certificado de estudio debe caber exactamente en 1 página.');
    }

    /**
     * Prueba H-CERT-MATRÍCULA-ESPACIOS-01:
     * Verifica que si una institución no tiene configurado municipio, departamento o rector,
     * no se muestren datos inventados y se presenten líneas para diligenciamiento manual.
     */
    public function test_enrollment_certificate_handles_missing_institution_data_safely(): void
    {
        $altInstitution = Institution::create([
            'name'        => 'Colegio Departamental San José',
            'city'        => null,
            'department'  => null,
            'district'    => null,
            'nit'         => '800999888-2',
            'dane_code'   => null,
            'icfes_code'  => null,
            'rector_name' => null,
            'address'     => null,
            'email'       => 'info@sanjose.edu.co',
            'phone'       => '3120000000',
            'logo_url'    => null,
            'is_active'   => true,
        ]);

        $altGradingSystem = \App\Models\GradingSystem::create([
            'institution_id' => $altInstitution->id,
            'name'           => 'Escala San José',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 1.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $altAcademicYear = AcademicYear::create([
            'institution_id'    => $altInstitution->id,
            'grading_system_id' => $altGradingSystem->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'is_active'         => true,
        ]);

        $altCourse = Course::create([
            'institution_id' => $altInstitution->id,
            'name'           => 'Grado Décimo',
            'level'          => 10,
            'academic_stage' => 'ACADEMIC',
            'is_active'      => true,
        ]);

        $altSection = Section::create([
            'institution_id'   => $altInstitution->id,
            'course_id'        => $altCourse->id,
            'academic_year_id' => $altAcademicYear->id,
            'name'             => '10-A',
            'shift'            => 'AFTERNOON',
            'capacity'         => 35,
            'is_active'        => true,
        ]);

        $altStudentUser = User::create([
            'institution_id' => $altInstitution->id,
            'first_name'     => 'Mariana',
            'last_name'      => 'López',
            'email'          => 'mariana.lopez@sanjose.edu.co',
            'username'       => 'mariana10',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $altStudentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $altStudent = Student::create([
            'institution_id' => $altInstitution->id,
            'user_id'        => $altStudentUser->id,
            'document'       => '1122334455',
            'is_active'      => true,
        ]);

        $altEnrollment = Enrollment::create([
            'institution_id'   => $altInstitution->id,
            'student_id'       => $altStudent->id,
            'section_id'       => $altSection->id,
            'academic_year_id' => $altAcademicYear->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-02-01',
            'is_active'        => true,
        ]);

        $response = $this->actingAs($altStudentUser)
            ->get("/api/certificates/enrollment/{$altEnrollment->id}");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');

        $viewData = [
            'enrollment'  => $altEnrollment,
            'student'     => $altStudent,
            'course'      => $altCourse,
            'section'     => $altSection,
            'year'        => $altAcademicYear,
            'institution' => $altInstitution,
            'logoBase64'  => null,
            'date'        => now(),
        ];

        $renderedHtml = view('certificates.student-enrollment', $viewData)->render();

        // En ningún lugar del documento (encabezado, cuerpo, pie) deben aparecer datos fijos de la institución piloto
        $this->assertStringNotContainsString('Santander de Quilichao', $renderedHtml);
        $this->assertStringNotContainsString('Resguardo Indígena de Canoas', $renderedHtml);
        $this->assertStringNotContainsString('Vereda Las Vueltas', $renderedHtml);
        $this->assertStringNotContainsString('Naturaleza Oficial', $renderedHtml);
        $this->assertStringNotContainsString('Cauca', $renderedHtml);
        $this->assertStringNotContainsString('Dr. Roberto Gómez', $renderedHtml);
        $this->assertStringNotContainsString('EL RECTOR', $renderedHtml);

        // Sin naturaleza configurada, la redacción es limpia
        $this->assertStringContainsString('La institución educativa ofrece', $renderedHtml);
        $this->assertStringContainsString('jornada Tarde.', $renderedHtml);

        // Espacios manuales para rector no configurado y ubicación vacía
        $this->assertStringContainsString('identificado con cédula de ciudadanía número __________________________', $renderedHtml);
        $this->assertStringContainsString('La presente certificación se expide en ____________________, ____________________, a los', $renderedHtml);
        $this->assertStringContainsString('Horario:</strong> __________________________________________________', $renderedHtml);
        $this->assertStringContainsString('Intensidad horaria semanal:</strong> __________ horas.', $renderedHtml);

        // Firma limpia sin nombre falso
        $this->assertStringContainsString('Rector(a)', $renderedHtml);
    }

    /**
     * Prueba H-CERT-MATRÍCULA-ESPACIOS-01:
     * Verifica el comportamiento cuando solo la ciudad o solo el departamento están configurados.
     */
    public function test_enrollment_certificate_handles_partial_location_safely(): void
    {
        $instWithCityOnly = clone $this->institution;
        $instWithCityOnly->city = 'Popayán';
        $instWithCityOnly->department = null;

        $viewDataA = [
            'enrollment'  => $this->enrollment,
            'student'     => $this->enrollment->student,
            'course'      => $this->enrollment->section->course,
            'section'     => $this->enrollment->section,
            'year'        => $this->enrollment->academicYear,
            'institution' => $instWithCityOnly,
            'logoBase64'  => null,
            'date'        => now(),
        ];
        $htmlA = view('certificates.student-enrollment', $viewDataA)->render();
        $this->assertStringContainsString('La presente certificación se expide en Popayán, ____________________, a los', $htmlA);

        $instWithDeptOnly = clone $this->institution;
        $instWithDeptOnly->city = null;
        $instWithDeptOnly->department = 'Valle del Cauca';

        $viewDataB = [
            'enrollment'  => $this->enrollment,
            'student'     => $this->enrollment->student,
            'course'      => $this->enrollment->section->course,
            'section'     => $this->enrollment->section,
            'year'        => $this->enrollment->academicYear,
            'institution' => $instWithDeptOnly,
            'logoBase64'  => null,
            'date'        => now(),
        ];
        $htmlB = view('certificates.student-enrollment', $viewDataB)->render();
        $this->assertStringContainsString('La presente certificación se expide en ____________________, Valle del Cauca, a los', $htmlB);
    }
}
