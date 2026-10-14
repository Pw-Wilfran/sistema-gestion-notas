<?php

namespace App\Services;

use App\Enums\AcademicYearStatus;
use App\Models\AcademicAssignment;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\Period;
use App\Models\AcademicEvent;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class AttendanceBusinessRules
{
    /**
     * Valida que la asignación esté activa y pertenezca a un año académico activo.
     */
    public function validateAssignment(AcademicAssignment $assignment): void
    {
        if (!$assignment->is_active) {
            throw ValidationException::withMessages([
                'assignment_id' => 'No se puede registrar asistencia: la asignación está inactiva.'
            ]);
        }

        $assignment->loadMissing('academicYear');
        
        if ($assignment->academicYear->status !== AcademicYearStatus::ACTIVE->value) {
            throw ValidationException::withMessages([
                'assignment_id' => 'No se puede registrar asistencia en un año académico que no está activo.',
            ]);
        }
    }

    /**
     * Valida que el periodo esté abierto y pertenezca al mismo año académico de la asignación.
     */
    public function validatePeriod(Period $period, AcademicAssignment $assignment): void
    {
        if ($period->status === 'CLOSED') {
            throw ValidationException::withMessages([
                'period_id' => 'No se pueden realizar cambios en la asistencia porque el periodo académico está cerrado.'
            ]);
        }

        if ($period->academic_year_id !== $assignment->academic_year_id) {
            throw ValidationException::withMessages([
                'period_id' => 'El periodo seleccionado no pertenece al mismo año académico de la asignación.'
            ]);
        }
    }

    /**
     * Valida que la fecha se encuentre dentro de los límites del periodo y sea un día académico válido.
     */
    public function validateDate(string $date, Period $period): void
    {
        $todayColombia = Carbon::now('America/Bogota')->toDateString();
        if ($date > $todayColombia) {
            throw ValidationException::withMessages([
                'date' => "No se puede registrar asistencia para una fecha futura ({$date})."
            ]);
        }

        if ($date < $period->start_date || $date > $period->end_date) {
            throw ValidationException::withMessages([
                'date' => "La fecha debe estar entre {$period->start_date} y {$period->end_date}."
            ]);
        }

        // Consultamos eventos académicos que crucen con la fecha
        $eventsQuery = AcademicEvent::where('institution_id', $period->institution_id)
            ->where('academic_year_id', $period->academic_year_id)
            ->where('is_active', true)
            ->where('start_date', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', $date);
            });

        // 1. Si existe un HOLIDAY (Festivo/No lectivo), se rechaza
        $isHoliday = (clone $eventsQuery)->where('type', 'HOLIDAY')->exists();
        if ($isHoliday) {
            throw ValidationException::withMessages([
                'date' => "No se puede registrar asistencia: la fecha {$date} está marcada como festivo o día no lectivo institucional."
            ]);
        }

        // 2. Si es fin de semana, se requiere un evento extraordinario (GENERAL o RECOVERY)
        $carbonDate = Carbon::parse($date);
        if ($carbonDate->isWeekend()) {
            $isExtraordinary = (clone $eventsQuery)->whereIn('type', ['GENERAL', 'RECOVERY'])->exists();
            if (!$isExtraordinary) {
                throw ValidationException::withMessages([
                    'date' => "No se puede registrar asistencia en fin de semana ({$date}) sin un evento académico extraordinario programado."
                ]);
            }
        }
    }

    /**
     * Valida que la matrícula esté activa, pertenezca a la sección y tenga vinculada la materia.
     */
    public function validateEnrollment(Enrollment $enrollment, AcademicAssignment $assignment): void
    {
        if ($enrollment->academicYear->institution_id !== $assignment->academicYear->institution_id) {
            throw ValidationException::withMessages([
                'students' => "La matrícula y la asignación no pertenecen a la misma institución."
            ]);
        }

        if (!$enrollment->is_active) {
            throw ValidationException::withMessages([
                'students' => "La matrícula del estudiante ID {$enrollment->id} está inactiva."
            ]);
        }

        if ($enrollment->section_id !== $assignment->section_id && !$assignment->isRotation()) {
            throw ValidationException::withMessages([
                'students' => "El estudiante ID {$enrollment->id} no pertenece al grupo asignado a esta materia."
            ]);
        }

        // Valida que el estudiante esté inscrito en la materia (course_subject_id)
        $hasSubject = EnrollmentSubject::where('enrollment_id', $enrollment->id)
            ->where('course_subject_id', $assignment->course_subject_id)
            ->where('is_active', true)
            ->exists();

        if (!$hasSubject) {
            throw ValidationException::withMessages([
                'students' => "El estudiante ID {$enrollment->id} no está inscrito activamente en esta materia."
            ]);
        }
    }
}
