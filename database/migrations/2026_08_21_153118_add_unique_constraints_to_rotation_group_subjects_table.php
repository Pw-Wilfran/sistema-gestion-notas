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
        Schema::table('rotation_group_subjects', function (Blueprint $table) {
            $table->unique(['rotation_group_id', 'course_subject_id'], 'uq_rotation_group_subject');
            $table->unique(['rotation_group_id', 'rotation_order'], 'uq_rotation_group_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rotation_group_subjects', function (Blueprint $table) {
            $table->dropUnique('uq_rotation_group_subject');
            $table->dropUnique('uq_rotation_group_order');
        });
    }
};
