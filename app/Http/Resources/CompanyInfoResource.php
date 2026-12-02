<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CompanyInfoResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address_line1' => $this->address_line1,
            'address_line2' => $this->address_line2,
            'city' => $this->city,
            'state' => $this->state,
            'pincode' => $this->pincode,
            'gstin' => $this->gstin,
            'pan' => $this->pan,
            'phone' => $this->phone,
            'email' => $this->email,
            'website' => $this->website,
            'logo_path' => $this->logo_path,
            'logo_url' => $this->logoUrl(),
            'footer_image_path' => $this->footer_image_path,
            'footer_image_url' => $this->footerImageUrl(),
            'updated_by' => $this->updated_by,
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
