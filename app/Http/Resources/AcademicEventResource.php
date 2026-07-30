<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AcademicEventResource extends JsonResource
{
    /**
     * Si es true, incluye description (solo en show).
     */
    public bool $withDescription = false;

    public function withDescription(bool $value = true): static
    {
        $this->withDescription = $value;
        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $today = now()->toDateString();

        // can_edit: solo si el evento aún no ha finalizado (is_active = true)
        $canEdit   = (bool) $this->is_active;

        // can_delete: solo si la fecha de inicio aún no ha pasado
        $eventDate = $this->start_date?->toDateString();
        $canDelete = $eventDate !== null && $eventDate >= $today;

        $data = [
            'id'         => $this->id,
            'title'      => $this->title,
            'start_date' => $eventDate,
            'end_date'   => $this->end_date?->toDateString(),
            'type'       => $this->type,
            'is_active'  => $this->is_active,

            'permissions' => [
                'can_edit'   => $canEdit,
                'can_delete' => $canDelete,
            ],
        ];

        // description solo en el detalle (show), no en el listado
        if ($this->withDescription) {
            $data['description'] = $this->description;
        }

        return $data;
    }
}
