<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SalesInvoiceResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'sales_order_id' => $this->sales_order_id,
            'party_id' => $this->party_id,
            'party_name' => $this->whenLoaded('party', fn () => $this->party?->party_name),
            'party_state_code' => $this->party_state_code,
            'gstin' => $this->gstin,
            'gst_type' => $this->gst_type,
            'vehicle_no' => $this->vehicle_no,
            'transport_mode' => $this->transport_mode,
            'eway_bill_no' => $this->eway_bill_no,
            'invoice_date' => $this->invoice_date?->toDateString(),
            'taxable_amount' => $this->taxable_amount,
            'tax_amount' => $this->tax_amount,
            'round_off' => $this->round_off,
            'net_amount' => $this->net_amount,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'items' => SalesInvoiceItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
