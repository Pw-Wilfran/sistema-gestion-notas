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
        // Obtener nombres de índices existentes
        $indexes = Schema::getIndexes('attendances');
        $indexNames = array_column($indexes, 'name');

        Schema::table('attendances', function (Blueprint $table) use ($indexNames) {
            if (!in_array('attendances_enrollment_id_assignment_id_date_unique', $indexNames)) {
                $table->unique(['enrollment_id', 'assignment_id', 'date']);
            }
            if (!in_array('attendances_assignment_id_index', $indexNames)) {
                $table->index('assignment_id');
            }
            if (!in_array('attendances_period_id_index', $indexNames)) {
                $table->index('period_id');
            }
            if (!in_array('attendances_date_index', $indexNames)) {
                $table->index('date');
            }
            if (!in_array('attendances_enrollment_id_index', $indexNames)) {
                $table->index('enrollment_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $indexes = Schema::getIndexes('attendances');
        $indexNames = array_column($indexes, 'name');

        Schema::table('attendances', function (Blueprint $table) use ($indexNames) {
            if (in_array('attendances_enrollment_id_assignment_id_date_unique', $indexNames)) {
                $table->dropUnique(['enrollment_id', 'assignment_id', 'date']);
            }
            if (in_array('attendances_assignment_id_index', $indexNames)) {
                $table->dropIndex(['assignment_id']);
            }
            if (in_array('attendances_period_id_index', $indexNames)) {
                $table->dropIndex(['period_id']);
            }
            if (in_array('attendances_date_index', $indexNames)) {
                $table->dropIndex(['date']);
            }
            if (in_array('attendances_enrollment_id_index', $indexNames)) {
                $table->dropIndex(['enrollment_id']);
            }
        });
    }
};
