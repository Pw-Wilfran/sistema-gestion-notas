<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'document'   => $this->document,
            'phone'      => $this->phone,
            'is_active'  => $this->is_active,
            'created_at' => $this->created_at,
            'user'       => new UserResource($this->whenLoaded('user')),

            'full_name' => $this->user?->first_name . ' ' . $this->user?->last_name,
        ];
    }
}
