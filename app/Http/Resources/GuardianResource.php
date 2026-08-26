<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\StudentResource;

class GuardianResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'document' => $this->document,
            'relationship' => $this->relationship,
            'phone' => $this->phone,
            'address' => $this->address,
            'is_active' => $this->is_active,

            'user' => $this->user ? [
                'id' => $this->user->id,
                'first_name' => $this->user->first_name,
                'last_name' => $this->user->last_name,
                'email' => $this->user->email,
                'username' => $this->user->username,
                'is_active' => $this->user->is_active,

                'roles' => $this->user->roles ? $this->user->roles->map(fn ($role) => [
                    'id' => $role->id,
                    'name' => $role->name,
                ]) : [],
            ] : null,

            'created_at' => $this->created_at,

            'students' => StudentResource::collection($this->whenLoaded('students')),
        ];
    }
}
