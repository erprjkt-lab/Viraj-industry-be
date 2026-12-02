<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class JobCardAcceptanceResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'movement_id' => $this->movement_id,
            'accepted_qty' => $this->accepted_qty,
            'short_qty' => $this->short_qty,
            'accepted_at' => $this->accepted_at?->toISOString(),
            'accepted_by' => $this->accepted_by,
        ];
    }
}
