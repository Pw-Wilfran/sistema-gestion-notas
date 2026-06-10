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
        Schema::table('report_cards', function (Blueprint $table) {
            $table->index('enrollment_id');
            $table->index('period_id');
            $table->index('generated_by');
            $table->index('report_type');
            
            $table->unique(['enrollment_id', 'period_id', 'report_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->dropIndex(['enrollment_id']);
            $table->dropIndex(['period_id']);
            $table->dropIndex(['generated_by']);
            $table->dropIndex(['report_type']);
            
            $table->dropUnique(['enrollment_id', 'period_id', 'report_type']);
        });
    }
};
