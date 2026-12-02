<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SupplierQuotationResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'purchase_enquiry_id' => $this->purchase_enquiry_id,
            'purchase_enquiry_supplier_id' => $this->purchase_enquiry_supplier_id,
            'supplier' => SupplierResource::make($this->whenLoaded('purchaseEnquirySupplier', fn () => $this->purchaseEnquirySupplier?->supplier)),
            'quotation_number' => $this->quotation_number,
            'quotation_date' => $this->quotation_date?->toDateString(),
            'valid_until' => $this->valid_until?->toDateString(),
            'currency_id' => $this->currency_id,
            'payment_terms' => $this->payment_terms,
            'delivery_terms' => $this->delivery_terms,
            'freight_amount' => $this->freight_amount,
            'other_charges' => $this->other_charges,
            'total_amount' => $this->total_amount,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'items' => SupplierQuotationItemResource::collection($this->whenLoaded('items')),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
