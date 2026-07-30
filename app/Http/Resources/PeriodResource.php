<?php

namespace App\Http\Resources;

use App\Services\PeriodService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodResource extends JsonResource
{
    /**
     * Si es true, se incluyen las estadísticas completas (solo para show).
     */
    public bool $withStatistics = false;

    /**
     * Pre-calculado desde el controller para evitar query extra de activities.
     * null = el service lo calculará si es necesario.
     */
    public ?bool $hasActivities = null;

    public function withStatistics(bool $value = true): static
    {
        $this->withStatistics = $value;
        return $this;
    }

    public function withHasActivities(bool $value): static
    {
        $this->hasActivities = $value;
        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var PeriodService $service */
        $service = app(PeriodService::class);

        $data = [
            'id'         => $this->id,
            'number'     => $this->number,
            'name'       => $this->name,
            'start_date' => $this->start_date?->toDateString(),
            'end_date'   => $this->end_date?->toDateString(),
            'percentage' => (float) $this->percentage,
            'status'     => $this->status,

            'permissions' => $service->getPermissions($this->resource, $this->hasActivities),
        ];

        // Solo en el endpoint de detalle (show) se incluyen estadísticas
        if ($this->withStatistics) {
            $data['statistics'] = $service->getStatistics($this->resource);
        }

        return $data;
    }
}
