<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StockIssueResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'source' => $this->stock_requisition_item_id ? 'REQUISITION' : 'DIRECT',
            'stock_requisition_item_id' => $this->stock_requisition_item_id,
            'item_id' => $this->item_id,
            'item_name' => $this->whenLoaded('item', fn () => $this->item?->item_name),
            'store_location_id' => $this->store_location_id,
            'store_location_name' => $this->whenLoaded('storeLocation', fn () => $this->storeLocation?->name),
            'batch_no' => $this->batch_no,
            'heat_no' => $this->heat_no,
            'issued_qty' => $this->issued_qty,
            'issue_date' => $this->issue_date?->toDateString(),
            'issued_by' => $this->issued_by,
            'issued_by_employee' => $this->whenLoaded('issuedByEmployee', fn () => $this->issuedByEmployee?->employee_name),
            'issued_to' => $this->issued_to,
            'issued_to_employee' => $this->whenLoaded('issuedToEmployee', fn () => $this->issuedToEmployee?->employee_name),
            'stock_movement_id' => $this->stock_movement_id,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
