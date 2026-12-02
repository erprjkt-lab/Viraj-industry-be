<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class JobCardQtyRevisionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'job_card_id' => $this->job_card_id,
            'old_qty' => $this->old_qty,
            'new_qty' => $this->new_qty,
            'reason' => $this->reason,
            'revised_by' => $this->revised_by,
            'revised_at' => $this->revised_at?->toISOString(),
        ];
    }
}
