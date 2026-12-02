<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RejectionReasonResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'reason' => $this->reason,
            'code' => $this->code,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
