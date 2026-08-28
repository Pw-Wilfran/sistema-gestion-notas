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
        Schema::create('course_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedSmallInteger('weekly_hours')->default(0);
            $table->unsignedSmallInteger('annual_hours')->default(0);
            $table->decimal('passing_score', 5, 2)->nullable();
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);

            $table->foreign('course_id')
                ->references('id')->on('courses')
                ->onDelete('restrict');

            $table->foreign('subject_id')
                ->references('id')->on('subjects')
                ->onDelete('restrict');

            $table->unique(['course_id', 'subject_id']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_subjects');
    }
};
