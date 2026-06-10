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
        Schema::create('rotation_group_subjects', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('rotation_group_id');
            $table->unsignedBigInteger('course_subject_id');
            $table->unsignedSmallInteger('rotation_order')->default(1);
            $table->boolean('is_active')->default(true);

            $table->foreign('rotation_group_id')
                ->references('id')->on('rotation_groups')
                ->onDelete('cascade');

            $table->foreign('course_subject_id')
                ->references('id')->on('course_subjects')
                ->onDelete('restrict');

            $table->unique(
                ['rotation_group_id', 'course_subject_id'],
                'uq_rgs_course'
            );
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rotation_group_subjects');
    }
};
