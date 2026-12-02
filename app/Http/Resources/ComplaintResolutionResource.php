<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ComplaintResolutionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'customer_complaint_id' => $this->customer_complaint_id,
            'report_number' => $this->report_number,
            'report_document' => $this->report_document,
            'report_document_url' => $this->report_document ? Storage::disk('public')->url($this->report_document) : null,
            'action_taken' => $this->action_taken,
            'customer_feedback_reference' => $this->customer_feedback_reference,
            'remark' => $this->remark,
            'resolved_by' => $this->resolved_by,
            'resolved_by_name' => $this->whenLoaded('resolvedByEmployee', fn () => $this->resolvedByEmployee?->employee_name),
            'resolved_at' => $this->resolved_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
