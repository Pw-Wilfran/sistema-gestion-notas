<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    /**
     * Si es true, incluye materias + datos académicos (solo en show).
     */
    public bool $withDetails = false;

    public function withDetails(bool $value = true): static
    {
        $this->withDetails = $value;
        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * Listado (withDetails = false):
     *   id, student{id, document, name}, section{id, name, course}, enrollment_date, status, permissions
     *
     * Detalle (withDetails = true):
     *   + academic_year, subjects[], observations
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hasAcademicData = $this->hasAcademicData();

        $data = [
            'id'              => $this->id,
            'enrollment_date' => $this->enrollment_date?->toDateString(),
            'status'          => $this->status,
            'list_number'     => $this->list_number,

            'student' => [
                'id'       => $this->student?->id,
                'document' => $this->student?->user?->document ?? $this->student?->document ?? null,
                'name'     => $this->student?->user?->full_name ?? $this->student?->full_name ?? null,
            ],

            'section' => [
                'id'       => $this->section?->id,
                'name'     => $this->section?->name,
                'capacity' => $this->section?->capacity,
                'course'=> [
                    'id'=> $this->section?->course?->id,
                    'name' => $this->section?->course?->name,
                ]
                
            ],

            'permissions' => [
                'can_edit'     => $this->status === 'ACTIVE',
                'can_withdraw' => $this->status === 'ACTIVE',
                'can_delete'   => !$hasAcademicData,
            ],
        ];

        // Solo en el detalle (show)
        if ($this->withDetails) {
            $data['academic_year'] = [
                'id'   => $this->academicYear?->id,
                'year' => $this->academicYear?->year,
            ];

            $data['observations'] = $this->observations ?? null;

            $data['subjects'] = $this->whenLoaded('enrollmentSubjects', function () {
                return $this->enrollmentSubjects->map(fn($es) => [
                    'id'   => $es->courseSubject?->subject?->id,
                    'name' => $es->courseSubject?->subject?->name,
                ])->filter(fn($s) => $s['id'] !== null)->values();
            }, []);

            $data['guardian'] = $this->whenLoaded('student', function () {
                if ($this->student && $this->student->relationLoaded('guardians')) {
                    $primary = $this->student->guardians->firstWhere('pivot.is_primary', true) 
                        ?? $this->student->guardians->first();
                    
                    if ($primary) {
                        return [
                            'id'    => $primary->id,
                            'name'  => $primary->user->full_name ?? $primary->document,
                            'phone' => $primary->phone ?? $primary->user->phone ?? null,
                        ];
                    }
                }
                return null;
            });
        }

        return $data;
    }

    /**
     * Verifica si la matrícula tiene información académica (notas o asistencia).
     * Usa withCount si está disponible para evitar queries extra.
     */
    private function hasAcademicData(): bool
    {
        // withCount cargados desde el controller (evita N+1)
        if (isset($this->grades_count)) {
            return $this->grades_count > 0
                || ($this->attendances_count ?? 0) > 0
                || ($this->period_results_count ?? 0) > 0
                || ($this->final_subject_results_count ?? 0) > 0
                || ($this->final_result_count ?? 0) > 0
                || ($this->report_cards_count ?? 0) > 0
                || ($this->recoveries_count ?? 0) > 0
                || ($this->report_observations_count ?? 0) > 0;
        }

        // Fallback si no viene el count
        return $this->grades()->exists()
            || $this->attendances()->exists()
            || $this->periodResults()->exists()
            || $this->finalSubjectResults()->exists()
            || $this->finalResult()->exists()
            || $this->reportCards()->exists()
            || $this->recoveries()->exists()
            || $this->reportObservations()->exists();
    }
}
