<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\GradingSystem;
use App\Models\Institution;
use App\Models\Role;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HAno01SectionAcademicYearImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private AcademicYear $year2026;
    private AcademicYear $year2027;
    private Course $course;
    private Section $section;
    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RoleSeeder']);

        $this->institution = Institution::create([
            'name'      => 'Institución H-AÑO-01',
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
            'academic_stage' => \App\Enums\AcademicStage::ACADEMIC,
            'is_active'      => true,
        ]);

        $this->section = Section::create([
            'institution_id'   => $this->institution->id,
            'course_id'        => $this->course->id,
            'academic_year_id' => $this->year2026->id,
            'name'             => '10-A',
            'classroom'        => 'Aula 101',
            'capacity'         => 35,
            'shift'            => \App\Enums\SectionShift::MORNING,
            'is_active'        => true,
        ]);

        $this->adminUser = User::factory()->create([
            'institution_id' => $this->institution->id,
        ]);
        $adminRole = Role::where('name', 'ADMINISTRADOR')->first();
        if ($adminRole) {
            $this->adminUser->roles()->attach($adminRole->id);
        }
    }

    /**
     * Prueba que intentar cambiar academic_year_id en una actualización de sección
     * es ignorado/bloqueado y la sección conserva su academic_year_id original.
     */
    public function test_updating_section_cannot_change_academic_year_id(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->putJson("/api/sections/{$this->section->id}", [
                'course_id'        => $this->course->id,
                'academic_year_id' => $this->year2027->id, // Intento de cambiar a 2027
                'name'             => '10-A',
                'classroom'        => 'Aula 102 Modificada',
                'capacity'         => 40,
                'shift'            => 'MORNING',
            ]);

        $response->assertOk();

        // Verificar en BD que el año académico NO cambió
        $this->section->refresh();
        $this->assertEquals($this->year2026->id, $this->section->academic_year_id);
        $this->assertEquals('Aula 102 Modificada', $this->section->classroom);
        $this->assertEquals(40, $this->section->capacity);
    }

    /**
     * Prueba que los demás campos editables de la sección continúan funcionando normalmente.
     */
    public function test_updating_section_editable_fields_works_normally(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->putJson("/api/sections/{$this->section->id}", [
                'name'      => '10-B',
                'classroom' => 'Lab Ciencias',
                'capacity'  => 30,
                'shift'     => 'AFTERNOON',
                'is_active' => false,
            ]);

        $response->assertOk();

        $this->section->refresh();
        $this->assertEquals('10-B', $this->section->name);
        $this->assertEquals('Lab Ciencias', $this->section->classroom);
        $this->assertEquals(30, $this->section->capacity);
        $this->assertEquals(\App\Enums\SectionShift::AFTERNOON, $this->section->shift);
        $this->assertFalse($this->section->is_active);
        $this->assertEquals($this->year2026->id, $this->section->academic_year_id);
    }

    /**
     * Prueba que crear una nueva sección continúa requiriendo y permitiendo academic_year_id.
     */
    public function test_creating_new_section_requires_and_accepts_academic_year(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/sections', [
                'course_id'        => $this->course->id,
                'academic_year_id' => $this->year2027->id,
                'name'             => '10-A', // Mismo nombre permitido porque es otro año
                'classroom'        => 'Aula 2027',
                'capacity'         => 35,
                'shift'            => 'MORNING',
            ]);

        $response->assertCreated();

        $newSection = Section::where('academic_year_id', $this->year2027->id)
            ->where('name', '10-A')
            ->first();

        $this->assertNotNull($newSection);
        $this->assertEquals($this->year2027->id, $newSection->academic_year_id);
    }
}
