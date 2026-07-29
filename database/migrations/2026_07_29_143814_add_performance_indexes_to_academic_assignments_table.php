<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Índices de rendimiento para academic_assignments.
 *
 * El índice único compuesto ya existe (uq_assignment_subject_section_year).
 * Esta migración añade índices adicionales para optimizar las consultas
 * más frecuentes del módulo de asignaciones y de Angular.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_assignments', function (Blueprint $table) {
            // Índice para listForYear() — filtra siempre por academic_year_id + is_active
            $table->index(['academic_year_id', 'is_active'], 'idx_aa_year_active');

            // Índice para scopeForTeacher() — consultas de "mis asignaciones"
            $table->index(['teacher_id', 'academic_year_id', 'is_active'], 'idx_aa_teacher_year_active');

            // Índice para filtros por sección
            $table->index(['section_id', 'academic_year_id', 'is_active'], 'idx_aa_section_year_active');
        });
    }

    public function down(): void
    {
        Schema::table('academic_assignments', function (Blueprint $table) {
            $table->dropIndex('idx_aa_year_active');
            $table->dropIndex('idx_aa_teacher_year_active');
            $table->dropIndex('idx_aa_section_year_active');
        });
    }
};
