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
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('grading_system_id');
            $table->unsignedBigInteger('institution_id')->nullable();
            $table->unsignedSmallInteger('year');
            $table->enum('status', ['ACTIVE', 'INACTIVE', 'CLOSED'])->default('INACTIVE');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(true);

            $table->foreign('grading_system_id')
                ->references('id')->on('grading_systems')
                ->onDelete('restrict');

            $table->foreign('institution_id')
                ->references('id')->on('institutions')
                ->onDelete('set null');

            $table->unique(['year', 'institution_id']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_years');
    }
};
