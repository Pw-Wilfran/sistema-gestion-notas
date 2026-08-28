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
        Schema::create('courses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();

            $table->string('name', 60);          // "Décimo", "Once"
            $table->unsignedTinyInteger('level'); // 10, 11
            $table->enum('academic_stage', [
                'BASIC_SECONDARY',
                'ACADEMIC',
                'TECHNICAL',
            ]);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['institution_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
