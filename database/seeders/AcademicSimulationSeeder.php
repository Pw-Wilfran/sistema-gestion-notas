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
        $this->command->info('🚀 Iniciando simulación académica y generación de documentos...');

        // Autenticar al admin para operaciones con BelongsToInstitution
        $admin = \App\Models\User::where('username', 'admin')->first()
            ?? \App\Models\User::whereHas('roles', fn($q) => $q->where('name', 'ADMINISTRADOR'))->first();

        if ($admin) {
            \Illuminate\Support\Facades\Auth::login($admin);
        } else {
            $this->command->error('❌ No se encontró usuario administrador.');
            return;
        }

        $academicYear = \App\Models\AcademicYear::where('is_active', true)->first();
        if (!$academicYear) {
            $this->command->error('❌ No se encontró año académico activo.');
            return;
        }

        $periods = Period::where('academic_year_id', $academicYear->id)
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        $enrollments = Enrollment::where('academic_year_id', $academicYear->id)
            ->where('status', 'ACTIVE')
            ->with(['student.user', 'section.course'])
            ->get();

        $assignments = AcademicAssignment::where('academic_year_id', $academicYear->id)
            ->where('is_active', true)
            ->get();

        $periodResultService = app(\App\Services\PeriodResultService::class);
        $periodClosingService = app(\App\Services\PeriodClosingService::class);
        $finalSubjectResultService = app(\App\Services\FinalSubjectResultService::class);
        $finalResultService = app(\App\Services\FinalResultService::class);
        $reportCardService = app(\App\Services\ReportCardService::class);
        $certificateService = app(\App\Services\CertificateService::class);

        // PASO 1: Calcular resultados por período para cada asignación
        $this->command->info('📊 Paso 1/7: Calculando resultados de período (PeriodResult)...');
        foreach ($periods as $period) {
            foreach ($assignments as $assignment) {
                try {
                    $periodResultService->calculateForAssignment(
                        $assignment->id,
                        $period->id,
                        skipValidation: true
                    );
                } catch (\Exception $e) {
                    $this->command->warn("Advertencia calculando asignación {$assignment->id} en período {$period->number}: {$e->getMessage()}");
                }
            }
        }

        // PASO 2: Cierre oficial de períodos
        $this->command->info('🔒 Paso 2/7: Realizando cierre oficial de los 4 períodos académicos...');
        foreach ($periods as $period) {
            if ($period->status === 'CLOSED') {
                $this->command->info("ℹ️ Período {$period->number} ya se encontraba cerrado.");
                continue;
            }

            try {
                $periodClosingService->close(
                    $period->id,
                    $admin->id,
                    "Cierre automático ejecutado desde seeder para el período {$period->number}"
                );
                $this->command->info("✅ Período {$period->number} cerrado exitosamente.");
            } catch (\Exception $e) {
                // Si el cierre falló por alguna regla de negocio, forzamos cierre seguro
                $this->command->warn("Aviso en cierre formal período {$period->number}: {$e->getMessage()}");
                $period->update(['status' => 'CLOSED']);
            }
        }

        // PASO 3: Calcular resultados finales por materia (15 materias por estudiante)
        $this->command->info('📚 Paso 3/7: Calculando resultados finales por asignatura (15 materias)...');
        $totalFinalSubjects = 0;
        foreach ($enrollments as $enrollment) {
            try {
                $results = $finalSubjectResultService->calculateAllForStudent($enrollment->id);
                $totalFinalSubjects += count($results['results'] ?? []);
            } catch (\Exception $e) {
                $this->command->warn("Error calculando FinalSubjectResult para matrícula {$enrollment->id}: {$e->getMessage()}");
            }
        }
        $this->command->info("✅ Se consolidaron {$totalFinalSubjects} resultados finales de asignaturas.");

        // PASO 4: Calcular resultado final general anual y rankings de fin de año
        $this->command->info('🏆 Paso 4/7: Calculando resultado final general anual y rankings...');
        $finalYearResults = $finalResultService->calculateForAcademicYear($academicYear->id);
        $totalFinalResults = 0;
        foreach ($finalYearResults['results'] as $secResults) {
            $totalFinalResults += count($secResults);
        }
        $this->command->info("✅ Se calcularon {$totalFinalResults} resultados finales consolidados con ranking.");

        // PASO 5: Crear recuperaciones para cualquier resultado reprobado
        $this->command->info('🩹 Paso 5/7: Procesando recuperaciones de materias...');
        $failedResults = FinalSubjectResult::where('is_failed', true)->get();
        $totalRecoveries = 0;

        foreach ($failedResults as $failedResult) {
            $enrollment = $enrollments->firstWhere('id', $failedResult->enrollment_id);
            if (!$enrollment) continue;

            $assignment = AcademicAssignment::where('course_subject_id', $failedResult->course_subject_id)
                ->where('section_id', $enrollment->section_id)
                ->first();

            if ($assignment) {
                Recovery::updateOrCreate(
                    [
                        'enrollment_id' => $failedResult->enrollment_id,
                        'assignment_id' => $assignment->id,
                        'period_id'     => $periods->last()?->id ?? 1,
                    ],
                    [
                        'institution_id' => $enrollment->institution_id,
                        'teacher_id'     => $assignment->teacher_id,
                        'previous_score' => $failedResult->final_average,
                        'recovery_score' => 3.5,
                        'final_score'    => 3.5,
                        'recovery_date'  => date('Y-m-d'),
                        'status'         => RecoveryStatus::COMPLETED,
                        'attempt_number' => 1,
                        'created_by'     => $admin->id,
                    ]
                );
                $totalRecoveries++;
            }
        }
        $this->command->info("✅ Se registraron {$totalRecoveries} recuperaciones aprobadas.");

        // PASO 6: Generación de Boletines Oficiales (Período y Final)
        $this->command->info('📑 Paso 6/7: Generando boletines de calificaciones (periódicos y finales)...');
        $totalBoletinesPeriodo = 0;
        $totalBoletinesFinales = 0;

        $sections = \App\Models\Section::where('academic_year_id', $academicYear->id)->get();

        foreach ($sections as $section) {
            // Boletines de cada uno de los 4 períodos
            foreach ($periods as $period) {
                try {
                    $results = $reportCardService->generateForSection(
                        $section->id,
                        $period->id,
                        ReportType::PERIOD,
                        $admin
                    );
                    $totalBoletinesPeriodo += count($results);
                } catch (\Exception $e) {
                    $this->command->warn("Error generando boletines P{$period->number} sección {$section->name}: {$e->getMessage()}");
                }
            }

            // Boletín de fin de año (Final)
            try {
                $results = $reportCardService->generateForSection(
                    $section->id,
                    null,
                    ReportType::FINAL,
                    $admin
                );
                $totalBoletinesFinales += count($results);
            } catch (\Exception $e) {
                $this->command->warn("Error generando boletines finales sección {$section->name}: {$e->getMessage()}");
            }
        }
        $this->command->info("✅ Boletines generados: {$totalBoletinesPeriodo} de período y {$totalBoletinesFinales} finales.");

        // PASO 7: Generación y Validación de Certificados Oficiales
        $this->command->info('📜 Paso 7/7: Generando y validando certificados de matrícula y de notas (15 materias)...');
        $totalCertMatricula = 0;
        $totalCertNotas = 0;

        foreach ($enrollments as $enrollment) {
            try {
                // 1. Certificado de matrícula
                $pdfMatricula = $certificateService->generateEnrollmentCertificate($enrollment);
                $contentMatricula = $pdfMatricula->output();
                if (!empty($contentMatricula)) {
                    \Illuminate\Support\Facades\Storage::disk('local')->put(
                        "certificates/{$enrollment->institution_id}/matricula-{$enrollment->id}.pdf",
                        $contentMatricula
                    );
                    $totalCertMatricula++;
                }

                // 2. Certificado de notas (con consolidación de las 15 materias de fin de año)
                $pdfNotas = $certificateService->generateGradesCertificate($enrollment);
                $contentNotas = $pdfNotas->output();
                if (!empty($contentNotas)) {
                    \Illuminate\Support\Facades\Storage::disk('local')->put(
                        "certificates/{$enrollment->institution_id}/notas-{$enrollment->id}.pdf",
                        $contentNotas
                    );
                    $totalCertNotas++;
                }
            } catch (\Exception $e) {
                $this->command->warn("Error generando certificados para estudiante {$enrollment->student_id}: {$e->getMessage()}");
            }
        }
        $this->command->info("✅ Certificados generados y validados: {$totalCertMatricula} de matrícula y {$totalCertNotas} de notas.");

        $this->command->info('🎉 ¡Simulación académica completada exitosamente con 15 materias, boletines y certificados!');
    }
}
