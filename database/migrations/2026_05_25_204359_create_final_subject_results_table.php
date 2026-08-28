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
        Schema::create('final_subject_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('course_subject_id');
            $table->unsignedBigInteger('grading_scale_id')->nullable();
            $table->decimal('final_average', 5, 2);
            $table->string('approval_status', 30)->nullable();
            $table->unsignedSmallInteger('ranking_position')->nullable();
            $table->unsignedTinyInteger('periods_failed')->default(0);
            $table->boolean('is_failed')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('enrollment_id')
                ->references('id')->on('enrollments')
                ->onDelete('cascade');

            $table->foreign('course_subject_id')
                ->references('id')->on('course_subjects')
                ->onDelete('restrict');

            $table->foreign('grading_scale_id')
                ->references('id')->on('grading_scales')
                ->onDelete('set null');

            $table->unique(
                ['enrollment_id', 'course_subject_id'],
                'uq_final_subject_result'
            );
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('final_subject_results');
    }
};
