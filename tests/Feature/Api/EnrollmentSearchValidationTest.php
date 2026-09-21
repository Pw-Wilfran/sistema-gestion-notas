<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentSearchValidationTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institutionA;
    private Institution $institutionB;
    private User $adminA;
    private User $adminB;
    private AcademicYear $yearA;
    private AcademicYear $yearB;
    private Section $sectionA1;
    private Section $sectionA2;
    private Enrollment $enrollment1;
    private Enrollment $enrollment2;
    private Enrollment $enrollment3;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        // Institución A
        $this->institutionA = Institution::create(['name' => 'Colegio A', 'is_active' => true]);

        $this->adminA = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Admin',
            'last_name'      => 'Colegio A',
            'email'          => 'admin.a@test.com',
            'username'       => 'admin_a',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->adminA->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        $gradingSystemA = \App\Models\GradingSystem::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Sistema Tradicional A',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->yearA = AcademicYear::create([
            'institution_id'    => $this->institutionA->id,
            'grading_system_id' => $gradingSystemA->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-11-30',
        ]);

        $courseA = Course::create([
            'institution_id' => $this->institutionA->id,
            'name'           => 'Sexto',
            'level'          => 6,
            'academic_stage' => 'BASIC_SECONDARY',
            'is_active'      => true,
        ]);

        $this->sectionA1 = Section::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->yearA->id,
            'course_id'        => $courseA->id,
            'name'             => '6-A',
            'capacity'         => 30,
            'is_active'        => true,
        ]);

        $this->sectionA2 = Section::create([
            'institution_id'   => $this->institutionA->id,
            'academic_year_id' => $this->yearA->id,
            'course_id'        => $courseA->id,
            'name'             => '6-B',
            'capacity'         => 30,
            'is_active'        => true,
        ]);

        // Estudiante 1: Carlos Santana, doc: 1010101
        $user1 = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Carlos',
            'last_name'      => 'Santana',
            'email'          => 'carlos@test.com',
            'username'       => 'carlos1',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $student1 = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $user1->id,
            'document'       => '1010101',
            'is_active'      => true,
        ]);
        $this->enrollment1 = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $student1->id,
            'section_id'       => $this->sectionA1->id,
            'academic_year_id' => $this->yearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-15',
            'list_number'      => 1,
            'is_active'        => true,
        ]);

        // Estudiante 2: Maria Rodriguez, doc: 2020202
        $user2 = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Maria',
            'last_name'      => 'Rodriguez',
            'email'          => 'maria@test.com',
            'username'       => 'maria2',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $student2 = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $user2->id,
            'document'       => '2020202',
            'is_active'      => true,
        ]);
        $this->enrollment2 = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $student2->id,
            'section_id'       => $this->sectionA2->id,
            'academic_year_id' => $this->yearA->id,
            'status'           => 'WITHDRAWN',
            'enrollment_date'  => '2026-01-16',
            'list_number'      => 2,
            'is_active'        => false,
        ]);

        // Estudiante 3: Juan Perez, doc: 3030303
        $user3 = User::create([
            'institution_id' => $this->institutionA->id,
            'first_name'     => 'Juan',
            'last_name'      => 'Perez',
            'email'          => 'juan@test.com',
            'username'       => 'juan3',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $student3 = Student::create([
            'institution_id' => $this->institutionA->id,
            'user_id'        => $user3->id,
            'document'       => '3030303',
            'is_active'      => true,
        ]);
        $this->enrollment3 = Enrollment::create([
            'institution_id'   => $this->institutionA->id,
            'student_id'       => $student3->id,
            'section_id'       => $this->sectionA1->id,
            'academic_year_id' => $this->yearA->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => '2026-01-17',
            'list_number'      => 3,
            'is_active'        => true,
        ]);

        // Institución B
        $this->institutionB = Institution::create(['name' => 'Colegio B', 'is_active' => true]);
        $this->adminB = User::create([
            'institution_id' => $this->institutionB->id,
            'first_name'     => 'Admin',
            'last_name'      => 'Colegio B',
            'email'          => 'admin.b@test.com',
            'username'       => 'admin_b',
            'password_hash'  => bcrypt('secret'),
            'is_active'      => true,
        ]);
        $this->adminB->roles()->attach(Role::where('name', 'ADMINISTRADOR')->first()->id);

        $gradingSystemB = \App\Models\GradingSystem::create([
            'institution_id' => $this->institutionB->id,
            'name'           => 'Sistema Tradicional B',
            'type'           => 'QUANTITATIVE',
            'min_value'      => 0.0,
            'max_value'      => 5.0,
            'passing_score'  => 3.0,
            'is_active'      => true,
        ]);

        $this->yearB = AcademicYear::create([
            'institution_id'    => $this->institutionB->id,
            'grading_system_id' => $gradingSystemB->id,
            'year'              => 2026,
            'status'            => 'ACTIVE',
            'start_date'        => '2026-01-01',
            'end_date'          => '2026-11-30',
        ]);
    }

    /**
     * 1. Search por nombre.
     */
    public function test_search_by_first_name()
    {
        $response = $this->actingAs($this->adminA)
            ->getJson("/api/academic-years/{$this->yearA->id}/enrollments?search=Carlos");

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($this->enrollment1->id, $data[0]['id']);
        $this->assertEquals('Carlos Santana', $data[0]['student']['name']);
    }

    /**
     * 2. Search por apellido.
     */
    public function test_search_by_last_name()
    {
        $response = $this->actingAs($this->adminA)
            ->getJson("/api/academic-years/{$this->yearA->id}/enrollments?search=Rodriguez");

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($this->enrollment2->id, $data[0]['id']);
        $this->assertEquals('Maria Rodriguez', $data[0]['student']['name']);
    }

    /**
     * 3. Search por nombre completo.
     */
    public function test_search_by_full_name()
    {
        $response = $this->actingAs($this->adminA)
            ->getJson("/api/academic-years/{$this->yearA->id}/enrollments?search=Juan Perez");

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($this->enrollment3->id, $data[0]['id']);
    }

    /**
     * 4. Search por número de documento (no debe fallar con 'Unknown column document').
     */
    public function test_search_by_document_does_not_throw_sql_error_and_finds_student()
    {
        $response = $this->actingAs($this->adminA)
            ->getJson("/api/academic-years/{$this->yearA->id}/enrollments?search=1010101");

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($this->enrollment1->id, $data[0]['id']);
        $this->assertEquals('1010101', $data[0]['student']['document']);
    }

    /**
     * 5. Búsqueda sin parámetro search devuelve todos los del año.
     */
    public function test_search_without_search_parameter_returns_all_enrollments()
    {
        $response = $this->actingAs($this->adminA)
            ->getJson("/api/academic-years/{$this->yearA->id}/enrollments");

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(3, $data);
        $this->assertEquals(3, $response->json('summary.total'));
        $this->assertEquals(2, $response->json('summary.active'));
        $this->assertEquals(1, $response->json('summary.withdrawn'));
    }

    /**
     * 6. Filtro por section_id.
     */
    public function test_filter_by_section_id()
    {
        $response = $this->actingAs($this->adminA)
            ->getJson("/api/academic-years/{$this->yearA->id}/enrollments?section_id={$this->sectionA1->id}");

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(2, $data);
        $ids = collect($data)->pluck('id')->toArray();
        $this->assertContains($this->enrollment1->id, $ids);
        $this->assertContains($this->enrollment3->id, $ids);
        $this->assertNotContains($this->enrollment2->id, $ids);
    }

    /**
     * 7. Filtro por status.
     */
    public function test_filter_by_status()
    {
        $response = $this->actingAs($this->adminA)
            ->getJson("/api/academic-years/{$this->yearA->id}/enrollments?status=WITHDRAWN");

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($this->enrollment2->id, $data[0]['id']);
    }

    /**
     * 8. Aislamiento multitenant: Admin de institución B no puede ver matrículas de institución A.
     */
    public function test_cross_tenant_isolation_is_enforced()
    {
        // Admin B intentando consultar el año de Institución A debe recibir 404
        $response = $this->actingAs($this->adminB)
            ->getJson("/api/academic-years/{$this->yearA->id}/enrollments");

        $response->assertStatus(404);

        // Admin B en su propio año debe ver 0 matrículas
        $responseOwn = $this->actingAs($this->adminB)
            ->getJson("/api/academic-years/{$this->yearB->id}/enrollments");

        $responseOwn->assertStatus(200);
        $this->assertCount(0, $responseOwn->json('data'));
    }
}
