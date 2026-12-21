<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ItemProcessRouteResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'process_id' => $this->process_id,
            'process_name' => $this->whenLoaded('process', fn () => $this->process->process_name),
            'sequence_no' => $this->sequence_no,
            'cycle_time_seconds' => $this->cycle_time_seconds,
            'cavity' => $this->cavity,
            'is_optional' => $this->is_optional,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
