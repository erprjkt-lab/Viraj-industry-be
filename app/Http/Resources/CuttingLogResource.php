<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CuttingLogResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'cutting_job_id' => $this->cutting_job_id,
            'log_date' => $this->log_date?->toDateString(),
            'qty_cut' => $this->qty_cut,
            'operator_id' => $this->operator_id,
            'operator_name' => $this->whenLoaded('operator', fn () => $this->operator?->employee_name),
        ];
    }
}
