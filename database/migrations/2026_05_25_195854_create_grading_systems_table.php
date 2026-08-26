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
        Schema::create('grading_systems', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();

            $table->string('name', 100);
            $table->enum('type', ['QUANTITATIVE', 'QUALITATIVE']);
            $table->decimal('min_value', 5, 2)->default(0.00);
            $table->decimal('max_value', 5, 2)->default(10.00);
            $table->decimal('passing_score', 5, 2);
            $table->unsignedTinyInteger('decimal_places')->default(2);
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
        Schema::dropIfExists('grading_systems');
    }
};
