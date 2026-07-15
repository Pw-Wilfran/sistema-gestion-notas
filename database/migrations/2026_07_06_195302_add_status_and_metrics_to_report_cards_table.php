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
            $table->enum('status', ['PENDING', 'GENERATING', 'GENERATED', 'FAILED'])->default('GENERATED')->after('report_type');
            $table->float('generated_seconds')->nullable()->after('status');
            $table->bigInteger('file_size')->nullable()->after('generated_seconds');
            $table->string('checksum')->nullable()->after('file_size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->dropColumn(['status', 'generated_seconds', 'file_size', 'checksum']);
        });
    }
};
