<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class JobCardMovementResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'job_card_id' => $this->job_card_id,
            'from_process_id' => $this->from_process_id,
            'from_process_name' => $this->whenLoaded('fromProcess', fn () => $this->fromProcess?->process_name),
            'to_process_id' => $this->to_process_id,
            'to_process_name' => $this->whenLoaded('toProcess', fn () => $this->toProcess?->process_name),
            'rejection_review_id' => $this->rejection_review_id,
            'is_rework' => (bool) $this->is_rework,
            'moved_qty' => $this->moved_qty,
            'moved_at' => $this->moved_at?->toISOString(),
            'moved_by' => $this->moved_by,
            'acceptances' => $this->whenLoaded('acceptances', fn () => JobCardAcceptanceResource::collection($this->acceptances)),
        ];
    }
}
