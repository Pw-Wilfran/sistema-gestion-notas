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
        Schema::table('enrollment_subjects', function (Blueprint $table) {
            $table->foreignId('period_id')->nullable()->constrained('periods')->nullOnDelete();
            
            // Add new unique constraint including period_id FIRST
            $table->unique(['enrollment_id', 'course_subject_id', 'period_id'], 'uq_enrollment_subj_period');
            
            // Then drop old unique constraint
            $table->dropUnique('uq_enrollment_subject');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('enrollment_subjects', function (Blueprint $table) {
            $table->dropUnique('uq_enrollment_subj_period');
            $table->unique(['enrollment_id', 'course_subject_id'], 'uq_enrollment_subject');
            
            $table->dropForeign(['period_id']);
            $table->dropColumn('period_id');
        });
    }
};
