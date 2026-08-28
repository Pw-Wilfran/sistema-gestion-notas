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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('assignment_id');
            $table->unsignedBigInteger('period_id');
            $table->date('date');
            $table->enum('status', ['PRESENT', 'ABSENT', 'LATE', 'JUSTIFIED'])->default('PRESENT');
            $table->string('observation', 255)->nullable();

            $table->foreign('enrollment_id')
                ->references('id')->on('enrollments')
                ->onDelete('cascade');

            $table->foreign('assignment_id')
                ->references('id')->on('academic_assignments')
                ->onDelete('cascade');

            $table->foreign('period_id')
                ->references('id')->on('periods')
                ->onDelete('restrict');

            // Un estudiante solo puede tener un registro de asistencia por día y asignación
            $table->unique(['enrollment_id', 'assignment_id', 'date'], 'uq_attendance_enrollment_assignment_date');

            $table->index('date');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
