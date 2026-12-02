<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseRequisitionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'requisition_number' => $this->requisition_number,
            'requisition_date' => $this->requisition_date?->toDateString(),
            'department_id' => $this->department_id,
            'department' => DepartmentResource::make($this->whenLoaded('department')),
            'priority' => $this->priority,
            'status' => $this->status,
            'display_status' => $this->display_status,
            'remarks' => $this->remarks,
            'approved_by' => $this->approved_by,
            'approved_by_employee' => EmployeeResource::make($this->whenLoaded('approvedBy')),
            'approved_at' => $this->approved_at?->toISOString(),
            'items' => PurchaseRequisitionItemResource::collection($this->whenLoaded('items')),
            'enquiry_created' => $this->whenLoaded('items', fn () => $this->items->contains(
                fn ($item) => $item->relationLoaded('purchaseEnquiryItems') && $item->purchaseEnquiryItems->isNotEmpty()
            )),
            'all_items_enquired' => $this->whenLoaded('items', fn () => $this->items->isNotEmpty() && $this->items->every(
                fn ($item) => $item->relationLoaded('purchaseEnquiryItems') && $item->purchaseEnquiryItems->isNotEmpty()
            )),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
