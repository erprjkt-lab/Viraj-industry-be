<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InspectionReadingResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'inspection_report_id' => $this->inspection_report_id,
            'parameter_id' => $this->parameter_id,
            'parameter_name' => $this->whenLoaded('parameter', fn () => $this->parameter?->parameter),
            'reading_date' => $this->reading_date?->toDateString(),
            'inspected_by' => $this->inspected_by,
            'measured_value' => $this->measured_value,
            'tolerance_min' => $this->tolerance_min,
            'tolerance_max' => $this->tolerance_max,
            'result' => $this->result,
        ];
    }
}
