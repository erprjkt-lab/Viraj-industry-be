<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StockAdjustmentItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'stock_adjustment_id' => $this->stock_adjustment_id,
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'batch_no' => $this->batch_no,
            'heat_no' => $this->heat_no,
            'serial_no' => $this->serial_no,
            'system_qty' => $this->system_qty,
            'physical_qty' => $this->physical_qty,
            'variance_qty' => $this->variance_qty,
            'remarks' => $this->remarks,
        ];
    }
}
