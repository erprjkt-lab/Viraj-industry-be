<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RejectionReviewResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'rejection_id' => $this->rejection_id,
            'reviewed_qty' => $this->reviewed_qty,
            'decision' => $this->decision,
            'reason_id' => $this->reason_id,
            'reason' => $this->whenLoaded('reason', fn () => $this->reason?->reason),
            'origin_type' => $this->origin_type,
            'machine_id' => $this->machine_id,
            'machine_name' => $this->whenLoaded('machine', fn () => $this->machine?->item_name),
            'vendor_id' => $this->vendor_id,
            'vendor_name' => $this->whenLoaded('vendor', fn () => $this->vendor?->party_name),
            'challan_item_id' => $this->challan_item_id,
            'challan_number' => $this->whenLoaded('challanItem', fn () => $this->challanItem?->challan?->challan_number),
            'rework_process_id' => $this->rework_process_id,
            'rework_process_name' => $this->whenLoaded('reworkProcess', fn () => $this->reworkProcess?->process_name),
            'status' => $this->status,
            'reviewed_by' => $this->reviewed_by,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at?->toISOString(),
            'remark' => $this->remark,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
