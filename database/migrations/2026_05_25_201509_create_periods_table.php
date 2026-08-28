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
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('academic_year_id');
            $table->string('name', 80);                    // "Primer Periodo"
            $table->unsignedTinyInteger('number');         // 1, 2, 3, 4
            $table->decimal('percentage', 5, 2);           // debe sumar 100
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['ACTIVE', 'INACTIVE', 'CLOSED'])->default('INACTIVE');
            $table->boolean('is_active')->default(true);

            $table->foreign('academic_year_id')
                ->references('id')->on('academic_years')
                ->onDelete('cascade');

            $table->unique(['academic_year_id', 'number']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('periods');
    }
};
