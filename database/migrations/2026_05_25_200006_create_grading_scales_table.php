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
        Schema::create('grading_scales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('grading_system_id');
            $table->string('name', 100);           // Ej: "Básico", "Superior"
            $table->string('abbreviation', 10)->nullable();
            $table->decimal('min_score', 5, 2);
            $table->decimal('max_score', 5, 2);
            $table->decimal('numeric_equivalent', 5, 2)->nullable();
            $table->boolean('is_passing')->default(false);

            $table->foreign('grading_system_id')
                ->references('id')->on('grading_systems')
                ->onDelete('cascade');

            $table->timestamps();

            $table->unique(['grading_system_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grading_scales');
    }
};
