<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InspectionReportResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'report_type' => $this->report_type,
            'job_card_id' => $this->job_card_id,
            'grn_id' => $this->grn_id,
            'grn_item_id' => $this->grn_item_id,
            'grn_received_qty' => $this->whenLoaded('grnItem', fn () => $this->grnItem?->received_qty !== null ? (float) $this->grnItem->received_qty : null),
            'grn_accepted_qty' => $this->whenLoaded('grnItem', fn () => $this->grnItem?->accepted_qty !== null ? (float) $this->grnItem->accepted_qty : null),
            'item_id' => $this->item_id,
            'item_name' => $this->whenLoaded('item', fn () => $this->item?->item_name),
            'report_number' => $this->report_number,
            'report_date' => $this->report_date?->toDateString(),
            'process_id' => $this->process_id,
            'process_name' => $this->whenLoaded('process', fn () => $this->process?->process_name),
            'item_revision' => $this->item_revision,
            'sampling_qty' => $this->sampling_qty,
            'ok_qty' => $this->ok_qty,
            'rejected_qty' => $this->rejected_qty,
            'attachment_path' => $this->attachment_path,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at?->toISOString(),
            'status' => $this->status,
            'readings' => InspectionReadingResource::collection($this->whenLoaded('readings')),
            'created_at' => $this->created_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
