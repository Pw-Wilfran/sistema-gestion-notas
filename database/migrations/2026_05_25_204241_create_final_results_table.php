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
        Schema::create('final_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('enrollment_id')->unique(); // 1:1 con enrollment
            $table->unsignedBigInteger('grading_scale_id')->nullable();
            $table->decimal('final_average', 5, 2);
            $table->string('final_status', 30)->nullable();  // PROMOVIDO, REPROBADO
            $table->unsignedSmallInteger('ranking_position')->nullable();
            $table->unsignedTinyInteger('failed_subjects')->default(0);
            $table->boolean('is_promoted')->default(false);

            $table->foreign('enrollment_id')
                ->references('id')->on('enrollments')
                ->onDelete('cascade');

            $table->foreign('grading_scale_id')
                ->references('id')->on('grading_scales')
                ->onDelete('set null');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('final_results');
    }
};
