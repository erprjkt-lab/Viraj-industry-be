<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StockAdjustmentResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'adjustment_number' => $this->adjustment_number,
            'adjustment_date' => $this->adjustment_date?->toDateString(),
            'location_id' => $this->location_id,
            'location' => LocationResource::make($this->whenLoaded('location')),
            'reason' => $this->reason,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'approved_by' => $this->approved_by,
            'approved_by_employee' => EmployeeResource::make($this->whenLoaded('approvedBy')),
            'approved_at' => $this->approved_at?->toISOString(),
            'items' => StockAdjustmentItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
