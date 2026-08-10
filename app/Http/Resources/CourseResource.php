<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\SectionResource;

class CourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'level'          => $this->level,
            'academic_stage' => $this->academic_stage,
            'description'    => $this->description,
            'is_active'      => $this->is_active,
            'subjects_count' => $this->whenCounted('courseSubjects'),
            'sections'       => SectionResource::collection($this->whenLoaded('sections')),
        ];
    }
}
