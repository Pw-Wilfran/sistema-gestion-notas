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
        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('recorded_by')->nullable()->after('observation')->constrained('users');
            $table->foreignId('updated_by')->nullable()->after('recorded_by')->constrained('users');
            $table->unique(['enrollment_id', 'assignment_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique(['enrollment_id', 'assignment_id', 'date']);
            $table->dropForeign(['recorded_by']);
            $table->dropForeign(['updated_by']);
            $table->dropColumn(['recorded_by', 'updated_by']);
        });
    }
};
