<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class JobCardChallanItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'challan_id' => $this->challan_id,
            'challan_request_id' => $this->challan_request_id,
            'job_card_id' => $this->job_card_id,
            'job_card_number' => $this->whenLoaded('jobCard', fn () => $this->jobCard?->job_card_number),
            'item_id' => $this->whenLoaded('jobCard', fn () => $this->jobCard?->item_id),
            'item_name' => $this->whenLoaded('jobCard', fn () => $this->jobCard?->item?->item_name),
            'process_id' => $this->process_id,
            'process_name' => $this->whenLoaded('process', fn () => $this->process?->process_name),
            'is_rework' => (bool) $this->is_rework,
            'dispatched_qty' => $this->dispatched_qty,
            'received_qty' => $this->received_qty,
            'rejected_qty' => $this->rejected_qty,
            'outstanding_qty' => number_format(max((float) $this->dispatched_qty - (float) $this->received_qty - (float) $this->rejected_qty, 0), 3, '.', ''),
            'weight' => $this->weight,
            'rate' => $this->rate,
            'amount' => $this->rate !== null ? number_format((float) $this->dispatched_qty * (float) $this->rate, 2, '.', '') : null,
        ];
    }
}
