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
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('area_id');
            $table->string('name', 120);
            $table->string('code', 20);
            $table->string('description', 255)->nullable();
            $table->string('course_type', 60)->nullable(); // obligatoria, electiva...
            $table->boolean('is_active')->default(true);

            $table->foreign('area_id')
                ->references('id')->on('areas')
                ->onDelete('restrict');

            $table->timestamps();

            $table->unique(['institution_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
