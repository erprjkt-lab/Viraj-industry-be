<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SalesQuotationResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'quotation_number' => $this->quotation_number,
            'sales_enquiry_id' => $this->sales_enquiry_id,
            'party_id' => $this->party_id,
            'party_name' => $this->whenLoaded('party', fn () => $this->party?->party_name),
            'party_state_code' => $this->party_state_code,
            'gstin' => $this->gstin,
            'gst_type' => $this->gst_type,
            'quotation_date' => $this->quotation_date?->toDateString(),
            'valid_until' => $this->valid_until?->toDateString(),
            'revision_no' => $this->revision_no,
            'previous_quotation_id' => $this->previous_quotation_id,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'items' => SalesQuotationItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
