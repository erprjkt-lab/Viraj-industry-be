<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class HsnCodeResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'hsn' => $this->hsn,
            'description' => $this->description,
            'gst_rate' => $this->gst_rate,
            'cgst_rate' => $this->cgst_rate,
            'sgst_rate' => $this->sgst_rate,
            'igst_rate' => $this->igst_rate,
            'cess_rate' => $this->cess_rate,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
