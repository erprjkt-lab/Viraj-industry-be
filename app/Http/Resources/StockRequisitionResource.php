<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StockRequisitionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'requisition_number' => $this->requisition_number,
            'requisition_date' => $this->requisition_date?->toDateString(),
            'department_id' => $this->department_id,
            'department' => DepartmentResource::make($this->whenLoaded('department')),
            'requested_by' => $this->requested_by,
            'requested_by_employee' => EmployeeResource::make($this->whenLoaded('requestedByEmployee')),
            'priority' => $this->priority,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'approved_by' => $this->approved_by,
            'approved_by_employee' => EmployeeResource::make($this->whenLoaded('approvedBy')),
            'approved_at' => $this->approved_at?->toISOString(),
            'items' => StockRequisitionItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
