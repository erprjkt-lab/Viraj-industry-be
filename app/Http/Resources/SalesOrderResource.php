<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SalesOrderResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'sales_quotation_id' => $this->sales_quotation_id,
            'party_id' => $this->party_id,
            'party_name' => $this->whenLoaded('party', fn () => $this->party?->party_name),
            'party_state_code' => $this->party_state_code,
            'gstin' => $this->gstin,
            'gst_type' => $this->gst_type,
            'order_date' => $this->order_date?->toDateString(),
            'customer_po_no' => $this->customer_po_no,
            'customer_po_date' => $this->customer_po_date?->toDateString(),
            'status' => $this->status,
            'approved_by' => $this->approved_by,
            'remarks' => $this->remarks,
            'items' => SalesOrderItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
