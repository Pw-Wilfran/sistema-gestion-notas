<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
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
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'phone'      => $this->phone,
            'address'    => $this->address,
            'is_active'  => (bool) $this->is_active,
            'user'       => new UserResource($this->whenLoaded('user')),
            'guardians'  => GuardianResource::collection($this->whenLoaded('guardians')),

            'full_name' => $this->user?->first_name . ' ' . $this->user?->last_name,
        ];
    }
}
