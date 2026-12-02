<?php

namespace App\Http\Resources;

use App\Models\StockMovement;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'location_id' => $this->location_id,
            'location' => LocationResource::make($this->whenLoaded('location')),
            'batch_no' => $this->batch_no,
            'heat_no' => $this->heat_no,
            'serial_no' => $this->serial_no,
            'transaction_type' => $this->transaction_type,
            'transaction_type_label' => StockMovement::TYPE_LABELS[$this->transaction_type] ?? null,
            'trans_id' => $this->trans_id,
            'trans_item_id' => $this->trans_item_id,
            'transaction_date' => $this->transaction_date?->toISOString(),
            'quantity' => $this->quantity,
            'in_out' => $this->in_out,
            'rate' => $this->rate,
            'reference_movement_id' => $this->reference_movement_id,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
