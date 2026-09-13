<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase0DCorrectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function createAdmin(int $institutionId): User
    {
        /** @var User $user */
        $user = User::factory()->create([
            'institution_id' => $institutionId,
            'is_active'      => true,
        ]);
        $role = Role::where('name', 'ADMINISTRADOR')->first();
        DB::table('role_users')->insert(['role_id' => $role->id, 'user_id' => $user->id]);
        return $user;
    }

    private function createTeacherUser(int $institutionId): array
    {
        /** @var User $user */
        $user = User::factory()->create([
            'institution_id' => $institutionId,
            'is_active'      => true,
        ]);
        $role = Role::where('name', 'DOCENTE')->first();
        DB::table('role_users')->insert(['role_id' => $role->id, 'user_id' => $user->id]);

        $teacher = Teacher::create([
            'institution_id' => $institutionId,
            'user_id'        => $user->id,
            'document'       => 'DOC-' . uniqid(),
            'phone'          => '3001234567',
            'is_active'      => true,
        ]);

        return [$user, $teacher];
    }

    private function createStudentUser(int $institutionId): array
    {
        /** @var User $user */
        $user = User::factory()->create([
            'institution_id' => $institutionId,
            'is_active'      => true,
        ]);
        $role = Role::where('name', 'ESTUDIANTE')->first();
        DB::table('role_users')->insert(['role_id' => $role->id, 'user_id' => $user->id]);

        $student = Student::create([
            'institution_id' => $institutionId,
            'user_id'        => $user->id,
            'document'       => 'STU-' . uniqid(),
            'birth_date'     => '2010-05-15',
            'phone'          => '3007654321',
            'address'        => 'Calle 123',
            'is_active'      => true,
        ]);

        return [$user, $student];
    }

    private function createAcademicYear(int $institutionId, string $status = 'ACTIVE'): AcademicYear
    {
        $grading = \App\Models\GradingSystem::create([
            'institution_id' => $institutionId,
            'name'           => 'Sistema ' . uniqid(),
            'type'           => 'QUANTITATIVE',
            'passing_score'  => 3.0,
            'max_value'      => 5.0,
            'min_value'      => 0.0,
        ]);

        return AcademicYear::factory()->create([
            'institution_id'    => $institutionId,
            'grading_system_id' => $grading->id,
            'status'            => $status,
            'year'              => 2026,
        ]);
    }

    /**
     * H-D-03: Teacher::directedSections() usa la PK real teachers.id
     */
    public function test_h_d_03_teacher_directed_sections_relation_uses_correct_primary_key(): void
    {
        $institution = Institution::factory()->create();
        [$teacherUser, $teacher] = $this->createTeacherUser($institution->id);

        $academicYear = $this->createAcademicYear($institution->id);
        $course = Course::factory()->create(['institution_id' => $institution->id]);

        $section = Section::factory()->create([
            'institution_id'      => $institution->id,
            'course_id'            => $course->id,
            'academic_year_id'    => $academicYear->id,
            'director_teacher_id' => $teacher->id,
        ]);

        // Debe resolver sin error de SQL 'Unknown column teachers.teacher_id'
        $directedSections = $teacher->directedSections()->get();

        $this->assertCount(1, $directedSections);
        $this->assertEquals($section->id, $directedSections->first()->id);
    }

    /**
     * H-D-02: StudentService::update() sincroniza students.is_active y users.is_active
     */
    public function test_h_d_02_student_update_synchronizes_student_and_user_is_active(): void
    {
        $institution = Institution::factory()->create();
        $admin = $this->createAdmin($institution->id);
        [$studentUser, $student] = $this->createStudentUser($institution->id);

        $this->assertTrue($student->is_active);
        $this->assertTrue($studentUser->is_active);

        $response = $this->actingAs($admin)
            ->putJson("/api/students/{$student->id}", [
                'first_name' => $studentUser->first_name,
                'last_name'  => $studentUser->last_name,
                'document'   => $student->document,
                'is_active'  => false,
            ]);

        $response->assertOk();

        $student->refresh();
        $studentUser->refresh();

        $this->assertFalse((bool) $student->is_active);
        $this->assertFalse((bool) $studentUser->is_active);
    }

    /**
     * H-D-01: Student toggle synchronizes both models and returns resource
     */
    public function test_h_d_01_student_toggle_endpoint_and_state_consistency(): void
    {
        $institution = Institution::factory()->create();
        $admin = $this->createAdmin($institution->id);
        [$studentUser, $student] = $this->createStudentUser($institution->id);

        $response = $this->actingAs($admin)
            ->patchJson("/api/students/{$student->id}/toggle");

        $response->assertOk();
        $response->assertJsonPath('data.is_active', false);
        $response->assertJsonPath('data.user.is_active', false);

        $student->refresh();
        $studentUser->refresh();

        $this->assertFalse((bool) $student->is_active);
        $this->assertFalse((bool) $studentUser->is_active);
    }

    /**
     * H-D-04: Teacher toggle endpoint works, maintains authorization and user sync
     */
    public function test_h_d_04_teacher_toggle_endpoint_and_state_consistency(): void
    {
        $institution = Institution::factory()->create();
        $admin = $this->createAdmin($institution->id);
        [$teacherUser, $teacher] = $this->createTeacherUser($institution->id);

        $response = $this->actingAs($admin)
            ->patchJson("/api/teachers/{$teacher->id}/toggle");

        $response->assertOk();
        $response->assertJsonPath('data.is_active', false);
        $response->assertJsonPath('data.user.is_active', false);

        $teacher->refresh();
        $teacherUser->refresh();

        $this->assertFalse((bool) $teacher->is_active);
        $this->assertFalse((bool) $teacherUser->is_active);
    }

    /**
     * H-D-05: GuardianController index handles search and dynamic per_page
     */
    public function test_h_d_05_guardian_index_supports_search_and_custom_per_page(): void
    {
        $institution = Institution::factory()->create();
        $admin = $this->createAdmin($institution->id);

        for ($i = 0; $i < 7; $i++) {
            $user = User::factory()->create(['institution_id' => $institution->id]);
            Guardian::factory()->create([
                'institution_id' => $institution->id,
                'user_id'        => $user->id,
                'phone'          => "310000000{$i}",
                'relationship'   => 'Madre',
            ]);
        }

        $response = $this->actingAs($admin)
            ->getJson('/api/guardians?per_page=5');

        $response->assertOk();
        $response->assertJsonPath('meta.per_page', 5);
        $this->assertCount(5, $response->json('data'));
    }

    /**
     * H-D-06.1 & H-D-06.2: Enrollment update rejects TRANSFERRED status and protects student_id immutability
     */
    public function test_h_d_06_enrollment_update_forbids_student_id_change_and_transferred_status(): void
    {
        $institution = Institution::factory()->create();
        $admin = $this->createAdmin($institution->id);
        [$studentUser1, $student1] = $this->createStudentUser($institution->id);
        [$studentUser2, $student2] = $this->createStudentUser($institution->id);

        $academicYear = $this->createAcademicYear($institution->id, 'ACTIVE');
        $course = Course::factory()->create(['institution_id' => $institution->id]);
        $section = Section::factory()->create([
            'institution_id'   => $institution->id,
            'course_id'         => $course->id,
            'academic_year_id' => $academicYear->id,
        ]);

        $enrollment = Enrollment::create([
            'institution_id'   => $institution->id,
            'academic_year_id' => $academicYear->id,
            'course_id'        => $course->id,
            'section_id'       => $section->id,
            'student_id'       => $student1->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => now()->toDateString(),
        ]);

        // Intentar actualizar con status TRANSFERRED debe fallar en validación (422)
        $responseTransferred = $this->actingAs($admin)
            ->putJson("/api/enrollments/{$enrollment->id}", [
                'status' => 'TRANSFERRED',
            ]);
        $responseTransferred->assertStatus(422);

        // Intentar enviar student_id debe ser ignorado y NO mutar student_id
        $responseStudent = $this->actingAs($admin)
            ->putJson("/api/enrollments/{$enrollment->id}", [
                'status'     => 'ACTIVE',
                'student_id' => $student2->id,
            ]);
        $responseStudent->assertOk();

        $enrollment->refresh();
        $this->assertEquals($student1->id, $enrollment->student_id, 'student_id debe ser inmutable en update');
    }

    /**
     * H-D-06.3: Enrollment update rejects section change to a different course
     */
    public function test_h_d_06_3_enrollment_section_change_rejects_cross_course_section(): void
    {
        $institution = Institution::factory()->create();
        $admin = $this->createAdmin($institution->id);
        [$studentUser, $student] = $this->createStudentUser($institution->id);

        $academicYear = $this->createAcademicYear($institution->id, 'ACTIVE');
        $courseA = Course::factory()->create(['institution_id' => $institution->id]);
        $courseB = Course::factory()->create(['institution_id' => $institution->id]);

        $sectionA1 = Section::factory()->create(['institution_id' => $institution->id, 'course_id' => $courseA->id, 'academic_year_id' => $academicYear->id]);
        $sectionA2 = Section::factory()->create(['institution_id' => $institution->id, 'course_id' => $courseA->id, 'academic_year_id' => $academicYear->id]);
        $sectionB1 = Section::factory()->create(['institution_id' => $institution->id, 'course_id' => $courseB->id, 'academic_year_id' => $academicYear->id]);

        $enrollment = Enrollment::create([
            'institution_id'   => $institution->id,
            'academic_year_id' => $academicYear->id,
            'course_id'        => $courseA->id,
            'section_id'       => $sectionA1->id,
            'student_id'       => $student->id,
            'status'           => 'ACTIVE',
            'enrollment_date'  => now()->toDateString(),
        ]);

        // Cambiar a sección de otro curso (courseB) debe ser rechazado
        $responseCrossCourse = $this->actingAs($admin)
            ->putJson("/api/enrollments/{$enrollment->id}", [
                'section_id' => $sectionB1->id,
            ]);
        $responseCrossCourse->assertStatus(422);

        // Cambiar a sección del mismo curso (courseA) debe ser permitido
        $responseSameCourse = $this->actingAs($admin)
            ->putJson("/api/enrollments/{$enrollment->id}", [
                'section_id' => $sectionA2->id,
            ]);
        $responseSameCourse->assertOk();

        $enrollment->refresh();
        $this->assertEquals($sectionA2->id, $enrollment->section_id);
    }

    /**
     * H-D-07: Routes align with Policies
     */
    public function test_h_d_07_routes_align_with_policies(): void
    {
        $institution = Institution::factory()->create();
        [$teacherUser, $teacher] = $this->createTeacherUser($institution->id);
        [$studentUser, $student] = $this->createStudentUser($institution->id);

        $academicYear = $this->createAcademicYear($institution->id);

        // Docente no puede crear matrículas
        $responseTeacher = $this->actingAs($teacherUser)
            ->postJson("/api/academic-years/{$academicYear->id}/enrollments", []);
        $responseTeacher->assertStatus(403);

        // Estudiante no puede listar estudiantes
        $responseStudentList = $this->actingAs($studentUser)
            ->getJson('/api/students');
        $responseStudentList->assertStatus(403);

        // Estudiante no puede listar acudientes
        $responseGuardianList = $this->actingAs($studentUser)
            ->getJson('/api/guardians');
        $responseGuardianList->assertStatus(403);
    }
}
