<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('academic_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedBigInteger('course_subject_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->unsignedBigInteger('section_id');
            $table->unsignedBigInteger('rotation_group_id')->nullable(); // solo para materias en rotación
            $table->boolean('is_active')->default(true);

            $table->foreign('teacher_id')
                ->references('id')->on('teachers')
                ->onDelete('restrict');

            $table->foreign('course_subject_id')
                ->references('id')->on('course_subjects')
                ->onDelete('restrict');

            $table->foreign('academic_year_id')
                ->references('id')->on('academic_years')
                ->onDelete('restrict');

            $table->foreign('section_id')
                ->references('id')->on('sections')
                ->onDelete('restrict');

            $table->foreign('rotation_group_id')
                ->references('id')->on('rotation_groups')
                ->onDelete('set null');

            // Evitar asignaciones duplicadas para el mismo grupo y materia en el mismo año
            $table->unique(
                ['course_subject_id', 'academic_year_id', 'section_id', 'rotation_group_id'],
                'uq_assignment_subject_section_year'
            );

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_assignments');
    }
};
