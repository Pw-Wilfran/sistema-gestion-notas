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
        Schema::create('period_closings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('period_id')->unique(); // 1:1 con periods
            $table->unsignedBigInteger('closed_by');           // FK -> users
            $table->timestamp('closed_at')->useCurrent();
            $table->boolean('grades_closed')->default(true);
            $table->boolean('recoveries_enabled')->default(false);
            $table->text('observations')->nullable();

            $table->foreign('period_id')
                ->references('id')->on('periods')
                ->onDelete('cascade');

            $table->foreign('closed_by')
                ->references('id')->on('users')
                ->onDelete('restrict');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('period_closings');
    }
};
