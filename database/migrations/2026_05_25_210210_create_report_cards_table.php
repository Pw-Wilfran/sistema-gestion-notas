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
        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('period_id')->nullable(); // null si es informe final
            $table->unsignedBigInteger('generated_by');          // FK -> users
            $table->timestamp('generated_at')->useCurrent();
            $table->string('report_path', 500)->nullable();
            $table->enum('report_type', ['PERIOD', 'FINAL'])->default('PERIOD');
 
            $table->foreign('enrollment_id')
                ->references('id')->on('enrollments')
                ->onDelete('cascade');
 
            $table->foreign('period_id')
                ->references('id')->on('periods')
                ->onDelete('restrict');
 
            $table->foreign('generated_by')
                ->references('id')->on('users')
                ->onDelete('restrict');
 
            $table->index('generated_at');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_cards');
    }
};
