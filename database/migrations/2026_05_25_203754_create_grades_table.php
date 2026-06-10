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
        Schema::create('grades', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('activity_id');
            $table->unsignedBigInteger('course_subject_id');
            $table->unsignedBigInteger('graded_by'); // FK -> users.id_user
            $table->decimal('value', 5, 2);
            $table->timestamps(); // created_at + updated_at

            $table->foreign('enrollment_id')
                ->references('id')->on('enrollments')
                ->onDelete('cascade');

            $table->foreign('activity_id')
                ->references('id')->on('activities')
                ->onDelete('cascade');

            $table->foreign('course_subject_id')
                ->references('id')->on('course_subjects')
                ->onDelete('restrict');

            $table->foreign('graded_by')
                ->references('id')->on('users')
                ->onDelete('restrict');

            // Un estudiante solo puede tener una nota por actividad
            $table->unique(['enrollment_id', 'activity_id'], 'uq_grade_enrollment_activity');

            $table->index(['enrollment_id', 'course_subject_id']);

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
