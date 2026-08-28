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
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('assignment_id');
            $table->unsignedBigInteger('period_id');
            $table->string('name', 150);
            $table->string('type', 60)->nullable();          // taller, examen, proyecto...
            $table->decimal('percentage', 5, 2);
            $table->decimal('max_score', 5, 2)->default(10.00);
            $table->date('due_date')->nullable();
            $table->enum('calculation_type', ['AVERAGE', 'SUM', 'PERCENTAGE'])->default('PERCENTAGE');
            $table->boolean('is_active')->default(true);

            $table->foreign('assignment_id')
                ->references('id')->on('academic_assignments')
                ->onDelete('cascade');

            $table->foreign('period_id')
                ->references('id')->on('periods')
                ->onDelete('restrict');

            $table->index('period_id');
            
            $table->timestamps();

            $table->unique(['assignment_id', 'period_id', 'name'], 'uq_activity_assignment_period_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
