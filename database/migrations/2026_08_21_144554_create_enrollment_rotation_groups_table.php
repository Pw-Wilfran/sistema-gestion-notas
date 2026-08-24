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
        Schema::create('enrollment_rotation_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('rotation_group_id');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('enrollment_id')
                ->references('id')->on('enrollments')
                ->onDelete('cascade');

            $table->foreign('rotation_group_id')
                ->references('id')->on('rotation_groups')
                ->onDelete('cascade');

            $table->unique(['enrollment_id', 'rotation_group_id'], 'uq_enrollment_rotation_group');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollment_rotation_groups');
    }
};
