<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstitutionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,

            'name'              => $this->name,
            'official_name'     => $this->official_name,
            'slogan'            => $this->slogan,
            'resolution'        => $this->resolution,

            'dane_code'         => $this->dane_code,
            'icfes_code'        => $this->icfes_code,
            'nit'               => $this->nit,

            'department'        => $this->department,
            'city'              => $this->city,
            'district'          => $this->district,
            'address'           => $this->address,

            'phone'             => $this->phone,
            'email'             => $this->email,
            'website'           => $this->website,

            'logo_url'          => $this->logo_url,
            'logo_public_id'    => $this->logo_public_id,

            'rector_name'       => $this->rector_name,

            'report_header'     => $this->report_header,
            'report_footer'     => $this->report_footer,

            'primary_color'     => $this->primary_color,
            'secondary_color'   => $this->secondary_color,

            'is_active'         => $this->is_active,
        ];
    }
}
