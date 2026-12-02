<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RejectionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'job_card_id' => $this->job_card_id,
            'job_card_number' => $this->whenLoaded('jobCard', fn () => $this->jobCard?->job_card_number),
            'job_card_date' => $this->whenLoaded('jobCard', fn () => $this->jobCard?->job_card_date?->toDateString()),
            'ordered_qty' => $this->whenLoaded('jobCard', fn () => $this->jobCard?->ordered_qty),
            'item_name' => $this->whenLoaded('jobCard', fn () => $this->jobCard?->item?->item_name),
            'party_name' => $this->whenLoaded('jobCard', fn () => $this->jobCard?->party?->party_name),
            'process_id' => $this->process_id,
            'process_name' => $this->whenLoaded('process', fn () => $this->process?->process_name),
            'process_log_id' => $this->process_log_id,
            'rejected_qty' => $this->rejected_qty,
            'pending_qty' => $this->whenLoaded('reviews', fn () => number_format(max(0, (float) $this->rejected_qty - $this->reviews->sum('reviewed_qty')), 3, '.', '')),
            'reviews' => RejectionReviewResource::collection($this->whenLoaded('reviews')),
            'reason_code' => $this->reason_code,
            'review_status' => $this->review_status,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
