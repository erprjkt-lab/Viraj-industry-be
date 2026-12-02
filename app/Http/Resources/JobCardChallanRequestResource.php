<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class JobCardChallanRequestResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'job_card_id' => $this->job_card_id,
            'job_card_number' => $this->whenLoaded('jobCard', fn () => $this->jobCard?->job_card_number),
            'item_name' => $this->whenLoaded('jobCard', fn () => $this->jobCard?->item?->item_name),
            'process_id' => $this->process_id,
            'process_name' => $this->whenLoaded('process', fn () => $this->process?->process_name),
            'is_rework' => (bool) $this->is_rework,
            'requested_qty' => $this->requested_qty,
            'dispatched_qty' => $this->dispatched_qty,
            'consumed_qty' => $this->consumed_qty,
            'pending_qty' => $this->pending_qty,
            'status' => $this->status,
            'requested_by' => $this->requested_by,
            'requested_by_name' => $this->whenLoaded('requestedByEmployee', fn () => $this->requestedByEmployee?->employee_name),
            'requested_at' => $this->requested_at?->toISOString(),
        ];
    }
}
