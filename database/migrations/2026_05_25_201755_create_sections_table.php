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
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->unsignedBigInteger('director_teacher_id')->nullable(); // director de grupo
            $table->string('name', 10);               // A, B, C
            $table->string('classroom', 60)->nullable();
            $table->unsignedSmallInteger('capacity')->default(40);
            $table->string('academic_program', 100)->nullable();
            $table->enum('shift', ['MORNING', 'AFTERNOON', 'FULL'])->default('MORNING');
            $table->boolean('is_active')->default(true);

            $table->foreign('course_id')
                ->references('id')->on('courses')
                ->onDelete('restrict');

            $table->foreign('academic_year_id')
                ->references('id')->on('academic_years')
                ->onDelete('restrict');

            $table->foreign('director_teacher_id')
                ->references('id')->on('teachers')
                ->onDelete('set null');

            $table->unique(['course_id', 'academic_year_id', 'name']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};
