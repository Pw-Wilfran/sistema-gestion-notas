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
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('section_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->enum('status', ['ACTIVE', 'WITHDRAWN', 'INACTIVE', 'CLOSED'])->default('ACTIVE');
            $table->date('enrollment_date');
            $table->text('observations')->nullable();
            $table->unsignedSmallInteger('list_number')->nullable();
            $table->boolean('is_active')->default(true);

            $table->foreign('student_id')
                ->references('id')->on('students')
                ->onDelete('restrict');

            $table->foreign('section_id')
                ->references('id')->on('sections')
                ->onDelete('restrict');

            $table->foreign('academic_year_id')
                ->references('id')->on('academic_years')
                ->onDelete('restrict');

            // Un estudiante solo puede tener una matrícula activa por año
            $table->unique(['student_id', 'academic_year_id'], 'uq_enrollment_student_year');

            $table->index('section_id');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
