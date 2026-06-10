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
        Schema::table('period_closings', function (Blueprint $table) {
            $table->unsignedInteger('total_students')->default(0);
            $table->unsignedInteger('total_results_generated')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('period_closings', function (Blueprint $table) {
            $table->dropColumn(['total_students', 'total_results_generated']);
        });
    }
};
