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
        Schema::table('period_results', function (Blueprint $table) {
            $table->unique(['enrollment_id', 'period_id', 'course_subject_id'], 'unique_period_result_per_student');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('period_results', function (Blueprint $table) {
            $table->dropUnique('unique_period_result_per_student');
        });
    }
};
