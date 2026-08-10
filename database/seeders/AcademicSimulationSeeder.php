<?php

namespace Database\Seeders;

use App\Enums\ReportType;
use App\Enums\RecoveryStatus;
use App\Models\Period;
use App\Models\Enrollment;
use App\Models\CourseSubject;
use App\Models\FinalSubjectResult;
use App\Models\Recovery;
use App\Models\AcademicAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AcademicSimulationSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Iniciando simulación académica...');

        $periods = Period::all();
        $enrollments = Enrollment::all();
        $admin = \App\Models\User::whereHas('roles', fn($q) => $q->where('name', 'ADMINISTRADOR'))->first();
        $academicAssignments = AcademicAssignment::all();

        $this->command->info('Calculando resultados de periodo...');
        foreach ($periods as $period) {
            foreach ($academicAssignments as $assignment) {
                try {
                    app(\App\Services\PeriodResultService::class)->calculateForAssignment(
                        $assignment->id,
                        $period->id,
                        skipValidation: true
                    );
                } catch (\Exception $e) {
                    $this->command->warn("Error calculando PeriodResult: {$e->getMessage()}");
                }
            }
        }

        $this->command->info('Cerrando periodos...');
        foreach ($periods as $period) {
            try {
                $this->command->info("Cerrando Period {$period->id}...");
                $result = app(\App\Services\PeriodClosingService::class)->close(
                    $period->id,
                    $admin->id,
                    'Cierre desde seeder'
                );
                $this->command->info("Successfully closed Period {$period->id}!");
            } catch (\Exception $e) {
                $this->command->error("Error cerrando periodo {$period->id}: {$e->getMessage()}");
                $this->command->error($e->getTraceAsString());
            }
        }

        $this->command->info('Calculando resultados finales por materia...');
        foreach ($enrollments as $enrollment) {
            try {
                app(\App\Services\FinalSubjectResultService::class)->calculateAllForStudent(
                    $enrollment->id
                );
            } catch (\Exception $e) {
                $this->command->warn("Error calculando FinalSubjectResult: {$e->getMessage()}");
            }
        }

        $this->command->info('Calculando resultados finales...');
        foreach ($enrollments as $enrollment) {
            try {
                app(\App\Services\FinalResultService::class)->calculateForStudent(
                    $enrollment->id
                );
            } catch (\Exception $e) {
                $this->command->warn("Error calculando FinalResult: {$e->getMessage()}");
            }
        }

        $this->command->info('Creando recuperaciones...');
        $failedResults = FinalSubjectResult::where('is_failed', true)->get();
        foreach ($failedResults as $failedResult) {
            $periodResult = \App\Models\PeriodResult::where('enrollment_id', $failedResult->enrollment_id)
                ->where('course_subject_id', $failedResult->course_subject_id)
                ->orderBy('id', 'desc')
                ->first();
                
            $enrollment = Enrollment::find($failedResult->enrollment_id);
            $assignment = AcademicAssignment::where('course_subject_id', $failedResult->course_subject_id)
                ->where('section_id', $enrollment->section_id)
                ->first();

            if ($assignment) {
                Recovery::create([
                    'enrollment_id' => $failedResult->enrollment_id,
                    'assignment_id' => $assignment->id,
                    'period_id' => $periodResult ? $periodResult->period_id : Period::first()->id,
                    'teacher_id' => $assignment->teacher_id,
                    'previous_score' => $failedResult->final_average,
                    'recovery_score' => fake()->randomFloat(2, 3.0, 5.0),
                    'final_score' => fake()->randomFloat(2, 3.0, 5.0),
                    'recovery_date' => fake()->date(),
                    'status' => RecoveryStatus::COMPLETED,
                    'attempt_number' => 1,
                    'created_by' => $admin->id,
                ]);
            }
        }

        $this->command->info('Generando boletines...');
        foreach ($enrollments as $enrollment) {
            foreach ($periods as $period) {
                try {
                    app(\App\Services\ReportCardService::class)->generateForStudent(
                        $enrollment->id,
                        $period->id,
                        ReportType::PERIOD,
                        false,
                        $admin
                    );
                } catch (\Exception $e) {
                    $this->command->warn("Error generando boletín de periodo: {$e->getMessage()}");
                }
            }
            try {
                app(\App\Services\ReportCardService::class)->generateForStudent(
                    $enrollment->id,
                    null,
                    ReportType::FINAL,
                    false,
                    $admin
                );
            } catch (\Exception $e) {
                $this->command->warn("Error generando boletín final: {$e->getMessage()}");
            }
        }

        $this->command->info('Simulación completada! 🎉');
    }
}
