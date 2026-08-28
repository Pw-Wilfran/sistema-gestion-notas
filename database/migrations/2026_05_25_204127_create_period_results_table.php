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
        Schema::create('period_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('period_id');
            $table->unsignedBigInteger('course_subject_id');
            $table->unsignedBigInteger('grading_scale_id')->nullable();
            $table->decimal('subject_average', 5, 2);
            $table->string('approval_status', 30)->nullable(); // APROBADO, REPROBADO

            $table->foreign('enrollment_id')
                ->references('id')->on('enrollments')
                ->onDelete('cascade');

            $table->foreign('period_id')
                ->references('id')->on('periods')
                ->onDelete('restrict');

            $table->foreign('course_subject_id')
                ->references('id')->on('course_subjects')
                ->onDelete('restrict');

            $table->foreign('grading_scale_id')
                ->references('id')->on('grading_scales')
                ->onDelete('set null');

            $table->unique(
                ['enrollment_id', 'period_id', 'course_subject_id'],
                'uq_period_result'
            );

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('period_results');
    }
};
