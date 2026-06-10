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
        Schema::create('report_observations', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('period_id');
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedBigInteger('course_subject_id')->nullable(); // null = observación general
            $table->enum('type', ['ACADEMIC', 'DISCIPLINARY', 'GENERAL'])->default('GENERAL');
            $table->text('observation');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('enrollment_id')
                ->references('id')->on('enrollments')
                ->onDelete('cascade');

            $table->foreign('period_id')
                ->references('id')->on('periods')
                ->onDelete('restrict');

            $table->foreign('teacher_id')
                ->references('id')->on('teachers')
                ->onDelete('restrict');

            $table->foreign('course_subject_id')
                ->references('id')->on('course_subjects')
                ->onDelete('set null');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_observations');
    }
};
