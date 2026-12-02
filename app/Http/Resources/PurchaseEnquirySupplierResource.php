<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseEnquirySupplierResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'purchase_enquiry_id' => $this->purchase_enquiry_id,
            'supplier_id' => $this->supplier_id,
            'supplier' => SupplierResource::make($this->whenLoaded('supplier')),
            'supplier_status' => $this->supplier_status,
            'sent_at' => $this->sent_at?->toISOString(),
            'response_received_at' => $this->response_received_at?->toISOString(),
            'remarks' => $this->remarks,
            'quotation' => SupplierQuotationResource::make($this->whenLoaded('quotation')),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
