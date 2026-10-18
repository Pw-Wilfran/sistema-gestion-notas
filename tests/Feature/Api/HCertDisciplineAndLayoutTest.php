<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Area;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\DisciplineResult;
use App\Models\Enrollment;
use App\Models\FinalResult;
use App\Models\FinalSubjectResult;
use App\Models\GradingScale;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CertificateService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HCertDisciplineAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected Institution $institution;
    protected GradingSystem $gradingSystem;
    protected GradingScale $scaleBajo;
    protected GradingScale $scaleBasico;
    protected GradingScale $scaleAlto;
    protected GradingScale $scaleSuperior;
    protected AcademicYear $academicYear;
    protected Course $course;
    protected Section $section;
    protected Teacher $directorTeacher;
    protected User $directorUser;
    protected User $studentUser;
    protected Student $student;
    protected Enrollment $enrollment;
    protected CertificateService $certificateService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->certificateService = app(CertificateService::class);

        // 1. Institución
        $this->institution = Institution::create([
            'name'          => 'Institución Educativa Departamental Nariño',
            'official_name' => 'Institución Educativa Departamental de Nariño',
            'city'          => 'Pasto',
            'department'    => 'Nariño',
            'district'      => 'Comuna Nueve',
            'address'       => 'Carrera 25 # 14-30',
            'nit'           => '900987654-3',
            'dane_code'     => '152001004321',
            'icfes_code'    => '152345',
            'resolution'    => 'Resolución Departamental 892 de 2021',
            'rector_name'   => 'Dra. Carmen Rosero',
            'phone'         => '3129876543',
            'email'         => 'contacto@colfronteranarino.edu.co',
            'is_active'     => true,
        ]);

        // 2. Sistema de Calificación (0.0 a 5.0, 1 decimal)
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

        // 3. Año Académico
        $this->academicYear = AcademicYear::create([
            'institution_id'    => $this->institution->id,
            'grading_system_id' => $this->gradingSystem->id,
            'year'              => 2026,
            'start_date'        => '2026-02-01',
            'end_date'          => '2026-11-30',
            'status'            => 'ACTIVE',
            'is_active'         => true,
        ]);

        // 4. Curso y Sección
        $this->course = Course::create([
            'institution_id' => $this->institution->id,
            'name'           => 'Grado Noveno',
            'level'          => 9,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->directorUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Director',
            'last_name'      => 'Seccion',
            'email'          => 'director@test.edu.co',
            'username'       => 'dir_seccion',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->directorUser->roles()->attach(Role::where('name', 'DOCENTE')->first()->id);
        $this->directorTeacher = Teacher::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->directorUser->id,
            'document'       => 'DOC-DIR-901',
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'      => $this->institution->id,
            'course_id'           => $this->course->id,
            'academic_year_id'    => $this->academicYear->id,
            'name'                => '9-A',
            'director_teacher_id' => $this->directorTeacher->id,
            'is_active'           => true,
        ]);

        // 5. Estudiante y Matrícula
        $this->studentUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Estudiante Modelo',
            'email'          => 'carlos@test.edu.co',
            'username'       => 'carlos_mod',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $this->studentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);
        $this->student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id'        => $this->studentUser->id,
            'document'       => '1098765432',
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
     * Helper para capturar el HTML renderizado por CertificateService.
     */
    protected function renderCertificateHtml(Enrollment $enrollment): string
    {
        $capturedViewData = null;
        view()->composer('certificates.student-grades', function ($view) use (&$capturedViewData) {
            $capturedViewData = $view->getData();
        });

        $pdf = $this->certificateService->generateGradesCertificate($enrollment);
        $this->assertNotNull($capturedViewData, 'La vista certificates.student-grades no fue invocada.');

        return view('certificates.student-grades', $capturedViewData)->render();
    }

    /**
     * Helper para crear 15 materias curriculares y resultados para la matrícula.
     */
    protected function create15SubjectsEnvironment(Enrollment $enrollment, float $finalAverage = 4.0): void
    {
        $subjectsData = [
            ['area' => 'Ciencias Exactas y Matemáticas', 'name' => 'Matemáticas', 'hours' => 4, 'score' => 4.0],
            ['area' => 'Ciencias Exactas y Matemáticas', 'name' => 'Geometría', 'hours' => 2, 'score' => 4.2],
            ['area' => 'Humanidades y Lengua Castellana', 'name' => 'Lengua Castellana', 'hours' => 4, 'score' => 4.1],
            ['area' => 'Idiomas Extranjeros', 'name' => 'Inglés', 'hours' => 3, 'score' => 3.8],
            ['area' => 'Ciencias Naturales y Educación Ambiental', 'name' => 'Biología', 'hours' => 3, 'score' => 3.9],
            ['area' => 'Ciencias Naturales y Educación Ambiental', 'name' => 'Química', 'hours' => 2, 'score' => 4.1],
            ['area' => 'Ciencias Naturales y Educación Ambiental', 'name' => 'Física', 'hours' => 2, 'score' => 4.0],
            ['area' => 'Ciencias Sociales y Humanas', 'name' => 'Ciencias Sociales', 'hours' => 3, 'score' => 4.2],
            ['area' => 'Ciencias Sociales y Humanas', 'name' => 'Filosofía', 'hours' => 2, 'score' => 3.8],
            ['area' => 'Ciencias Sociales y Humanas', 'name' => 'Economía y Política', 'hours' => 1, 'score' => 4.3],
            ['area' => 'Tecnología e Informática', 'name' => 'Informática', 'hours' => 2, 'score' => 4.4],
            ['area' => 'Educación Física y Deportes', 'name' => 'Educación Física', 'hours' => 2, 'score' => 4.0],
            ['area' => 'Educación Artística', 'name' => 'Educación Artística', 'hours' => 2, 'score' => 3.9],
            ['area' => 'Ética, Valores y Religión', 'name' => 'Ética y Valores', 'hours' => 1, 'score' => 4.2],
            ['area' => 'Ética, Valores y Religión', 'name' => 'Educación Religiosa', 'hours' => 1, 'score' => 4.1],
        ];

        $areasCache = [];
        foreach ($subjectsData as $sData) {
            $areaName = $sData['area'];
            if (!isset($areasCache[$areaName])) {
                $areasCache[$areaName] = Area::create([
                    'institution_id' => $enrollment->institution_id,
                    'name'           => $areaName,
                    'is_active'      => true,
                ]);
            }
            $area = $areasCache[$areaName];

            $subject = Subject::create([
                'institution_id' => $enrollment->institution_id,
                'area_id'        => $area->id,
                'name'           => $sData['name'],
                'code'           => 'SUB-' . uniqid() . '-' . rand(10, 99),
                'is_active'      => true,
            ]);

            $cs = CourseSubject::create([
                'institution_id' => $enrollment->institution_id,
                'course_id'      => $enrollment->section->course_id,
                'subject_id'     => $subject->id,
                'weekly_hours'   => $sData['hours'],
                'passing_score'  => 3.0,
                'is_required'    => true,
                'is_active'      => true,
            ]);

            FinalSubjectResult::create([
                'institution_id'    => $enrollment->institution_id,
                'enrollment_id'     => $enrollment->id,
                'course_subject_id' => $cs->id,
                'final_average'     => $sData['score'],
                'approval_status'   => 'APPROVED',
                'ranking_position'  => 1,
                'periods_failed'    => 0,
                'is_failed'         => false,
            ]);
        }

        FinalResult::create([
            'institution_id'   => $enrollment->institution_id,
            'enrollment_id'    => $enrollment->id,
            'grading_scale_id' => $this->scaleAlto->id,
            'final_average'    => $finalAverage,
            'final_status'     => 'APPROVED',
            'ranking_position' => 1,
            'failed_subjects'  => 0,
            'is_promoted'      => true,
        ]);
    }

    /**
     * TEST 1: Matrícula con nota de Disciplina 3.5 y promedio general 4.0:
     * El certificado debe mostrar la nota de Disciplina correspondiente a Básico, no Alto por el promedio.
     */
    public function test_01_discipline_renders_real_score_and_basic_scale_not_academic_average_scale(): void
    {
        $this->create15SubjectsEnvironment($this->enrollment, finalAverage: 4.0);

        // Calificación real de Disciplina: 3.5 (Básico)
        DisciplineResult::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $this->enrollment->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 3.5,
        ]);

        $html = $this->renderCertificateHtml($this->enrollment);

        // Debe contener COMPORTAMIENTO Y DISCIPLINA
        $this->assertStringContainsString('COMPORTAMIENTO Y DISCIPLINA', $html);

        // Debe reflejar la calificación real de disciplina: 3.5 y su escala Básico
        $this->assertStringContainsString('3.5 - Básico', $html);

        // La fila de disciplina NO debe decir "Alto"
        // Extraer la fila de disciplina en el HTML
        preg_match('/<tr class="discipline-row">(.*?)<\/tr>/s', $html, $matches);
        $this->assertNotEmpty($matches, 'No se encontró la fila <tr class="discipline-row"> en el certificado.');
        $disciplineRowHtml = $matches[1];

        $this->assertStringContainsString('3.5 - Básico', $disciplineRowHtml);
        $this->assertStringNotContainsString('Alto', $disciplineRowHtml, 'Defecto detectado: La fila de disciplina tomó la escala "Alto" del promedio académico general.');
    }

    /**
     * TEST 2: Matrícula sin registro de Disciplina:
     * El certificado debe mostrar "-" o indicador neutral, sin errores ni valoración inventada.
     */
    public function test_02_discipline_absent_renders_neutral_dash_without_falsifying_grade(): void
    {
        $this->create15SubjectsEnvironment($this->enrollment, finalAverage: 4.5);

        // NO se crea DisciplineResult
        $this->assertDatabaseMissing('discipline_results', [
            'enrollment_id' => $this->enrollment->id,
        ]);

        $html = $this->renderCertificateHtml($this->enrollment);

        $this->assertStringContainsString('COMPORTAMIENTO Y DISCIPLINA', $html);

        // Extraer la fila de disciplina
        preg_match('/<tr class="discipline-row">(.*?)<\/tr>/s', $html, $matches);
        $this->assertNotEmpty($matches);
        $disciplineRowHtml = $matches[1];

        // Debe contener el guión neutral
        $this->assertStringContainsString('-', $disciplineRowHtml);
        // NO debe contener la escala "Alto" o "Superior" del promedio
        $this->assertStringNotContainsString('Alto', $disciplineRowHtml);
        $this->assertStringNotContainsString('Superior', $disciplineRowHtml);
    }

    /**
     * TEST 3: El certificado conserva las asignaturas, intensidades horarias, calificaciones y áreas.
     */
    public function test_03_certificate_preserves_all_subjects_areas_and_weekly_hours(): void
    {
        $this->create15SubjectsEnvironment($this->enrollment, finalAverage: 4.0);

        $html = $this->renderCertificateHtml($this->enrollment);

        $this->assertStringContainsString('Ciencias Exactas y Matemáticas', $html);
        $this->assertStringContainsString('Matemáticas', $html);
        $this->assertStringContainsString('Geometría', $html);
        $this->assertStringContainsString('Lengua Castellana', $html);
        $this->assertStringContainsString('Inglés', $html);
        $this->assertStringContainsString('Biología', $html);
        $this->assertStringContainsString('Química', $html);
        $this->assertStringContainsString('Física', $html);
        $this->assertStringContainsString('Ciencias Sociales', $html);
        $this->assertStringContainsString('Filosofía', $html);
        $this->assertStringContainsString('Economía y Política', $html);
        $this->assertStringContainsString('Informática', $html);
        $this->assertStringContainsString('Educación Física', $html);
        $this->assertStringContainsString('Educación Artística', $html);
        $this->assertStringContainsString('Ética y Valores', $html);
        $this->assertStringContainsString('Educación Religiosa', $html);
    }

    /**
     * TEST 4: La fecha de expedición se presenta en español.
     */
    public function test_04_expedition_date_is_presented_in_spanish(): void
    {
        $this->create15SubjectsEnvironment($this->enrollment, finalAverage: 4.0);

        $html = $this->renderCertificateHtml($this->enrollment);

        // La fecha debe contener "días del mes de" en minúsculas y el mes en español
        $this->assertStringContainsString('días del mes de', $html);
        $this->assertStringNotContainsString('January', $html);
        $this->assertStringNotContainsString('February', $html);
        $this->assertStringNotContainsString('March', $html);
        $this->assertStringNotContainsString('April', $html);
        $this->assertStringNotContainsString('May', $html);
        $this->assertStringNotContainsString('June', $html);
        $this->assertStringNotContainsString('July', $html);
        $this->assertStringNotContainsString('August', $html);
        $this->assertStringNotContainsString('September', $html);
        $this->assertStringNotContainsString('October', $html);
        $this->assertStringNotContainsString('November', $html);
        $this->assertStringNotContainsString('December', $html);
    }

    /**
     * TEST 5 & 6: El PDF se genera en tamaño carta y con 15 asignaturas tiene exactamente 1 SOLA PÁGINA.
     */
    public function test_05_and_06_certificate_with_15_subjects_fits_in_single_letter_page(): void
    {
        $this->create15SubjectsEnvironment($this->enrollment, finalAverage: 4.2);

        DisciplineResult::create([
            'institution_id' => $this->institution->id,
            'enrollment_id'  => $this->enrollment->id,
            'teacher_id'     => $this->directorTeacher->id,
            'score'          => 4.5,
        ]);

        $pdf = $this->certificateService->generateGradesCertificate($this->enrollment);
        $output = $pdf->output();

        $this->assertNotEmpty($output);

        // Verificación de número de páginas en DomPDF
        $pageCount = $pdf->getCanvas()->get_page_count();

        // También validación directa en la estructura de objetos /Type /Page del PDF binario
        preg_match_all('/\/Type\s*\/Page\b/', $output, $matches);
        $rawPageCount = count($matches[0]);

        $this->assertEquals(1, $pageCount, "El PDF con 15 asignaturas tiene {$pageCount} páginas en DomPDF Canvas; se requiere exactamente 1 página.");
        $this->assertEquals(1, $rawPageCount, "El PDF binario tiene {$rawPageCount} objetos /Page; se requiere exactamente 1 página.");
    }

    /**
     * TEST 7: Los datos institucionales siguen correspondiendo a la institución de la matrícula y sin duplicaciones.
     */
    public function test_07_institutional_data_matches_enrollment_institution_without_duplicates(): void
    {
        $this->create15SubjectsEnvironment($this->enrollment, finalAverage: 4.0);

        $html = $this->renderCertificateHtml($this->enrollment);

        $this->assertStringContainsString('Institución Educativa Departamental Nariño', $html);
        $this->assertStringContainsString('Pasto', $html);
        $this->assertStringContainsString('Nariño', $html);
        $this->assertStringContainsString('Comuna Nueve', $html);
        $this->assertStringContainsString('Carrera 25 # 14-30', $html);
        $this->assertStringContainsString('900987654-3', $html);
        $this->assertStringContainsString('152001004321', $html);
        $this->assertStringContainsString('152345', $html);
        $this->assertStringContainsString('Resolución Departamental 892 de 2021', $html);
        $this->assertStringContainsString('Dra. Carmen Rosero', $html);

        // Sin entidades literales &nbsp; en el pie de página
        $this->assertStringNotContainsString('&amp;nbsp;', $html);
        $this->assertStringNotContainsString('nbsp  nbsp', $html);
    }

    /**
     * TEST 8: La autorización existente de la ruta y la política del certificado permanecen intactas.
     */
    public function test_08_certificate_route_authorization_and_policy_remain_intact(): void
    {
        $this->create15SubjectsEnvironment($this->enrollment, finalAverage: 4.0);

        // 1. Acceso no autenticado debe retornar 401
        $this->getJson("/api/certificates/grades/{$this->enrollment->id}")
            ->assertStatus(401);

        // 2. Acceso autenticado como el estudiante propietario debe retornar 200 (PDF stream)
        $response = $this->actingAs($this->studentUser)
            ->get("/api/certificates/grades/{$this->enrollment->id}");

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));

        // 3. Acceso autenticado por un estudiante de OTRA institución/matrícula debe retornar 403
        $otherStudentUser = User::create([
            'institution_id' => $this->institution->id,
            'first_name'     => 'Otro',
            'last_name'      => 'Estudiante',
            'email'          => 'otro@test.edu.co',
            'username'       => 'otro_user',
            'password_hash'  => bcrypt('password'),
            'is_active'      => true,
        ]);
        $otherStudentUser->roles()->attach(Role::where('name', 'ESTUDIANTE')->first()->id);

        $this->actingAs($otherStudentUser)
            ->get("/api/certificates/grades/{$this->enrollment->id}")
            ->assertStatus(403);
    }
}
