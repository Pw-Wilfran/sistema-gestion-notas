<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Section;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    public function __construct(
        private EnrollmentSubjectService $enrollmentSubjectService
    ) {}

    // ─────────────────────────────────────────────────────────────────────────
    //  CREAR
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Crea una matrícula y genera automáticamente los EnrollmentSubjects.
     *
     * @param array $data  Campos validados: student_id, section_id, enrollment_date, observations?
     * @param AcademicYear $academicYear  Viene de la ruta, no del body.
     */
    public function create(array $data, AcademicYear $academicYear): Enrollment
    {
        return DB::transaction(function () use ($data, $academicYear) {

            // 1. Año académico no puede estar CLOSED
            if ($academicYear->status === 'CLOSED') {
                throw ValidationException::withMessages([
                    'academic_year' => 'No se pueden crear matrículas en un año académico cerrado.',
                ]);
            }

            // 2. El año debe estar ACTIVE para matricular
            if ($academicYear->status !== 'ACTIVE') {
                throw ValidationException::withMessages([
                    'academic_year' => 'Solo se pueden crear matrículas en el año académico activo.',
                ]);
            }

            $student = \App\Models\Student::findOrFail($data['student_id']);
            $section = Section::findOrFail($data['section_id']);

            // 3. Integridad Institucional: estudiante y sección deben pertenecer a la misma institución del año
            if ($student->institution_id !== $academicYear->institution_id) {
                throw ValidationException::withMessages([
                    'student_id' => 'El estudiante no pertenece a la institución del año académico.',
                ]);
            }

            if ($section->institution_id !== $academicYear->institution_id) {
                throw ValidationException::withMessages([
                    'section_id' => 'La sección no pertenece a la institución del año académico.',
                ]);
            }

            // 4. La sección debe pertenecer al mismo año académico
            if ($section->academic_year_id !== $academicYear->id) {
                throw ValidationException::withMessages([
                    'section_id' => 'La sección no pertenece al año académico seleccionado.',
                ]);
            }

            // 5. Estado Activo: Estudiante y sección deben estar activos
            if (!$student->is_active) {
                throw ValidationException::withMessages([
                    'student_id' => 'No se puede matricular a un estudiante inactivo.',
                ]);
            }

            if (!$section->is_active) {
                throw ValidationException::withMessages([
                    'section_id' => 'No se puede matricular en una sección inactiva.',
                ]);
            }

            // 6. El estudiante no puede tener otra matrícula en el mismo año
            $exists = Enrollment::where('student_id', $data['student_id'])
                ->where('academic_year_id', $academicYear->id)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'student_id' => 'El estudiante ya tiene una matrícula en este año académico.',
                ]);
            }

            // 7. La sección no puede estar sobre su capacidad
            $currentStudents = Enrollment::where('section_id', $section->id)
                ->where('status', 'ACTIVE')
                ->count();

            if ($section->capacity && $currentStudents >= $section->capacity) {
                throw ValidationException::withMessages([
                    'section_id' => "La sección {$section->name} ha alcanzado su capacidad máxima ({$section->capacity} estudiantes).",
                ]);
            }

            // Número de lista automático (máximo actual + 1)
            $listNumber = Enrollment::where('section_id', $section->id)->max('list_number') + 1;

            $enrollment = Enrollment::create([
                'student_id'       => $data['student_id'],
                'section_id'       => $data['section_id'],
                'academic_year_id' => $academicYear->id,
                'enrollment_date'  => $data['enrollment_date'],
                'observations'     => $data['observations'] ?? null,
                'list_number'      => $listNumber,
                'status'           => 'ACTIVE',
                'is_active'        => true,
            ]);

            // Generar automáticamente los EnrollmentSubjects (materias)
            $this->enrollmentSubjectService->generateForEnrollment(
                $enrollment->load('section')
            );

            return $enrollment;
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  ACTUALIZAR
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Actualiza una matrícula validando el cambio de sección.
     */
    public function update(Enrollment $enrollment, array $data): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $data) {
            if ($enrollment->status === 'WITHDRAWN') {
                throw ValidationException::withMessages([
                    'enrollment' => 'No se puede modificar una matrícula retirada.',
                ]);
            }

            if (isset($data['section_id']) && $data['section_id'] != $enrollment->section_id) {
                $newSection = Section::findOrFail($data['section_id']);

                if ($newSection->institution_id !== $enrollment->institution_id) {
                    throw ValidationException::withMessages([
                        'section_id' => 'La nueva sección no pertenece a la misma institución de la matrícula.',
                    ]);
                }

                if ($newSection->academic_year_id !== $enrollment->academic_year_id) {
                    throw ValidationException::withMessages([
                        'section_id' => 'La nueva sección no pertenece al mismo año académico de la matrícula.',
                    ]);
                }

                $currentSection = $enrollment->section;
                if ($currentSection && $newSection->course_id !== $currentSection->course_id) {
                    throw ValidationException::withMessages([
                        'section_id' => 'No se puede cambiar la matrícula a una sección de un curso diferente.',
                    ]);
                }

                if (!$newSection->is_active) {
                    throw ValidationException::withMessages([
                        'section_id' => 'No se puede transferir a una sección inactiva.',
                    ]);
                }

                if ($newSection->capacity) {
                    $currentStudents = Enrollment::where('section_id', $newSection->id)
                        ->where('status', 'ACTIVE')
                        ->count();

                    if ($currentStudents >= $newSection->capacity) {
                        throw ValidationException::withMessages([
                            'section_id' => "La sección {$newSection->name} ha alcanzado su capacidad máxima ({$newSection->capacity} estudiantes).",
                        ]);
                    }
                }

                $data['list_number'] = (Enrollment::where('section_id', $newSection->id)->max('list_number') ?? 0) + 1;

                $enrollment->enrollmentRotationGroups()
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            unset($data['student_id'], $data['academic_year_id']);

            if (isset($data['status'])) {
                $data['is_active'] = ($data['status'] === 'ACTIVE');
            }

            $enrollment->update($data);

            return $enrollment->fresh();
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  RETIRAR
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Cambia el estado de la matrícula a WITHDRAWN.
     * Más seguro que eliminar: mantiene el historial académico.
     */
    public function withdraw(Enrollment $enrollment): Enrollment
    {
        if ($enrollment->status !== 'ACTIVE') {
            throw ValidationException::withMessages([
                'enrollment' => 'Solo se puede retirar una matrícula que esté activa.',
            ]);
        }

        $enrollment->update([
            'status'    => 'WITHDRAWN',
            'is_active' => false,
        ]);

        return $enrollment->fresh();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  ELIMINAR
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Verifica si la matrícula puede eliminarse (sin datos académicos).
     */
    public function canDelete(Enrollment $enrollment): bool
    {
        return !$enrollment->grades()->exists()
            && !$enrollment->attendances()->exists()
            && !$enrollment->periodResults()->exists()
            && !$enrollment->finalSubjectResults()->exists()
            && !$enrollment->finalResult()->exists()
            && !$enrollment->reportCards()->exists()
            && !$enrollment->recoveries()->exists()
            && !$enrollment->reportObservations()->exists();
    }
}