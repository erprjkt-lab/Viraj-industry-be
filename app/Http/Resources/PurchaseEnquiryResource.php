<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseEnquiryResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'enquiry_number' => $this->enquiry_number,
            'enquiry_date' => $this->enquiry_date?->toDateString(),
            'enquiry_due_date' => $this->enquiry_due_date?->toDateString(),
            'priority' => $this->priority,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'items' => PurchaseEnquiryItemResource::collection($this->whenLoaded('items')),
            'suppliers' => PurchaseEnquirySupplierResource::collection($this->whenLoaded('suppliers')),
            'purchase_order_id' => $this->whenLoaded('purchaseOrders', fn () => $this->purchaseOrders->first()?->id),
            'purchase_order_number' => $this->whenLoaded('purchaseOrders', fn () => $this->purchaseOrders->first()?->po_number),
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
