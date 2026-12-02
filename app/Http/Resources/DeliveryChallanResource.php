<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryChallanResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'challan_number' => $this->challan_number,
            'party_id' => $this->party_id,
            'party_name' => $this->whenLoaded('party', fn () => $this->party?->party_name),
            'party_state_code' => $this->party_state_code,
            'gstin' => $this->gstin,
            'gst_type' => $this->gst_type,
            'challan_date' => $this->challan_date?->toDateString(),
            'vehicle_no' => $this->vehicle_no,
            'lr_no' => $this->lr_no,
            'lr_date' => $this->lr_date?->toDateString(),
            'transporter_name' => $this->transporter_name,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'items' => DeliveryChallanItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
