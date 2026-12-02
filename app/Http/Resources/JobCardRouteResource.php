<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class JobCardRouteResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'process_id' => $this->process_id,
            'process_name' => $this->whenLoaded('process', fn () => $this->process->process_name),
            'sequence_no' => $this->sequence_no,
        ];
    }
}
