<?php

namespace App\Services;

use App\Models\ReportObservation;
use App\Models\Enrollment;
use App\Models\Period;
use Illuminate\Validation\ValidationException;

class ReportObservationService
{
    /**
     * Crear una nueva observación.
     */
    public function create(array $data): ReportObservation
    {
        $this->validateBusinessRules($data);

        return ReportObservation::create($data);
    }

    /**
     * Actualizar una observación existente.
     */
    public function update(ReportObservation $observation, array $data): ReportObservation
    {
        // Combinamos datos actuales con nuevos para validar reglas de negocio
        $combinedData = array_merge($observation->toArray(), $data);
        $this->validateBusinessRules($combinedData);

        $observation->update($data);
        return $observation->fresh();
    }

    /**
     * Eliminar una observación.
     */
    public function delete(ReportObservation $observation): void
    {
        $observation->delete();
    }

    /**
     * Validar reglas de negocio específicas.
     */
    private function validateBusinessRules(array $data): void
    {
        // 1. El estudiante debe estar matriculado (ya validado por exists en Request)
        $enrollment = Enrollment::findOrFail($data['enrollment_id']);

        // 2. El período debe pertenecer al año académico de la matrícula
        $period = Period::findOrFail($data['period_id']);
        if ($period->academic_year_id !== $enrollment->academic_year_id) {
            throw ValidationException::withMessages([
                'period_id' => 'El periodo seleccionado no pertenece al año académico de la matrícula.'
            ]);
        }

        // 3. Si es observación académica, exigir course_subject_id
        if ($data['type'] === 'ACADEMIC' && empty($data['course_subject_id'])) {
            throw ValidationException::withMessages([
                'course_subject_id' => 'Las observaciones académicas requieren especificar una materia.'
            ]);
        }

        // 4. Si es observación general/disciplinaria, el course_subject_id puede ser null (ya manejado por nullable)
    }
}
