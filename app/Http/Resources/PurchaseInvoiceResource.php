<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseInvoiceResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'supplier_id' => $this->supplier_id,
            'supplier_name' => $this->whenLoaded('supplier', fn () => $this->supplier?->party_name),
            'supplier_invoice_no' => $this->supplier_invoice_no,
            'supplier_invoice_date' => $this->supplier_invoice_date?->toDateString(),
            'invoice_date' => $this->invoice_date?->toDateString(),
            'taxable_amount' => $this->taxable_amount,
            'tax_amount' => $this->tax_amount,
            'net_amount' => $this->net_amount,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'items' => PurchaseInvoiceItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
