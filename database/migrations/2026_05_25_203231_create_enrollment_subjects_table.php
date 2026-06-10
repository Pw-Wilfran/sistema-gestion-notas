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
        Schema::create('enrollment_subjects', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('course_subject_id');
            $table->unsignedBigInteger('rotation_group_id')->nullable();
            $table->string('type', 60)->nullable();       // obligatoria, electiva
            $table->enum('status', ['ENROLLED', 'DROPPED', 'COMPLETED'])->default('ENROLLED');
            $table->date('selected_at')->nullable();
            $table->boolean('is_active')->default(true);

            $table->foreign('enrollment_id')
                ->references('id')->on('enrollments')
                ->onDelete('cascade');

            $table->foreign('course_subject_id')
                ->references('id')->on('course_subjects')
                ->onDelete('restrict');

            $table->foreign('rotation_group_id')
                ->references('id')->on('rotation_groups')
                ->onDelete('set null');

            $table->unique(['enrollment_id', 'course_subject_id'], 'uq_enrollment_subject');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollment_subjects');
    }
};
