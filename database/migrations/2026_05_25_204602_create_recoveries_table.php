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
        Schema::create('recoveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('assignment_id');
            $table->unsignedBigInteger('period_id');
            $table->unsignedBigInteger('teacher_id');
            $table->decimal('previous_score', 5, 2)->nullable();
            $table->decimal('recovery_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->date('recovery_date')->nullable();
            $table->text('activities_done')->nullable();
            $table->text('achievements')->nullable();
            $table->text('observations')->nullable();
            $table->unsignedTinyInteger('attempt_number')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->enum('status', ['PENDING', 'COMPLETED', 'CANCELLED'])->default('PENDING');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('enrollment_id')
                ->references('id')->on('enrollments')
                ->onDelete('cascade');

            $table->foreign('assignment_id')
                ->references('id')->on('academic_assignments')
                ->onDelete('restrict');

            $table->foreign('period_id')
                ->references('id')->on('periods')
                ->onDelete('restrict');

            $table->foreign('teacher_id')
                ->references('id')->on('teachers')
                ->onDelete('restrict');

            $table->foreign('created_by')
                ->references('id')->on('users')
                ->onDelete('set null');

            $table->unique(['enrollment_id', 'assignment_id', 'period_id', 'attempt_number'], 'uq_recovery_attempt');
            
            $table->index('enrollment_id');
            $table->index('assignment_id');
            $table->index('teacher_id');
            $table->index('status');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recoveries');
    }
};
