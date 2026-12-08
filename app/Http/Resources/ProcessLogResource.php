<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProcessLogResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'job_card_id' => $this->job_card_id,
            'process_id' => $this->process_id,
            'process_name' => $this->whenLoaded('process', fn () => $this->process?->process_name),
            'previous_process_id' => $this->previous_process_id,
            'performed_by_type' => $this->performed_by_type,
            'processor_employee_id' => $this->processor_employee_id,
            'processor_employee_name' => $this->whenLoaded('processorEmployee', fn () => $this->processorEmployee?->employee_name),
            'processor_party_id' => $this->processor_party_id,
            'processor_party_name' => $this->whenLoaded('processorParty', fn () => $this->processorParty?->party_name),
            'operator_id' => $this->operator_id,
            'operator_name' => $this->whenLoaded('operator', fn () => $this->operator?->employee_name),
            'shift_id' => $this->shift_id,
            'shift_name' => $this->whenLoaded('shift', fn () => $this->shift?->shift_name),
            'log_date' => $this->log_date?->toDateTimeString(),
            'ok_qty' => $this->ok_qty,
            'rejected_qty' => $this->rejected_qty,
            'bypassed_qty' => $this->bypassed_qty,
            'inbound_challan_item_id' => $this->inbound_challan_item_id,
            'inbound_challan_number' => $this->whenLoaded('inboundChallanItem', fn () => $this->inboundChallanItem?->challan?->challan_number),
            'inbound_rework_review_id' => $this->inbound_rework_review_id,
            'is_rework' => (bool) $this->is_rework,
            'received_doc_no' => $this->received_doc_no,
            'weight_kg' => $this->weight_kg,
            'finished_weight_kg' => $this->finished_weight_kg,
            'conversion_ratio' => $this->conversion_ratio,
            'production_seconds' => $this->production_seconds,
            'downtime_seconds' => $this->downtime_seconds,
            'remark' => $this->remark,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
