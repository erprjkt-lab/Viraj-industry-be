<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseOrderResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'po_number' => $this->po_number,
            'po_date' => $this->po_date?->toDateString(),
            'supplier_id' => $this->supplier_id,
            'supplier' => SupplierResource::make($this->whenLoaded('supplier')),
            'purchase_enquiry_id' => $this->purchase_enquiry_id,
            'purchase_enquiry_supplier_id' => $this->purchase_enquiry_supplier_id,
            'currency_id' => $this->currency_id,
            'payment_terms' => $this->payment_terms,
            'delivery_terms' => $this->delivery_terms,
            'freight_amount' => $this->freight_amount,
            'other_charges' => $this->other_charges,
            'taxable_amount' => $this->taxable_amount,
            'tax_amount' => $this->tax_amount,
            'net_amount' => $this->net_amount,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'items' => PurchaseOrderItemResource::collection($this->whenLoaded('items')),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'approved_by' => $this->approved_by,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
