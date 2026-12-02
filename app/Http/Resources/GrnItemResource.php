<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class GrnItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'grn_id' => $this->grn_id,
            'grn_no' => $this->whenLoaded('grn', fn () => $this->grn?->grn_no),
            'grn_date' => $this->whenLoaded('grn', fn () => $this->grn?->grn_date?->toDateString()),
            'supplier_id' => $this->whenLoaded('grn', fn () => $this->grn?->supplier_id),
            'supplier_name' => $this->whenLoaded('grn', fn () => $this->grn?->supplier?->party_name),
            'po_item_id' => $this->po_item_id,
            'po_item' => PurchaseOrderItemResource::make($this->whenLoaded('poItem')),
            'item_id' => $this->item_id,
            'item' => ItemResource::make($this->whenLoaded('item')),
            'grade_id' => $this->grade_id,
            'grade' => MaterialGradeResource::make($this->whenLoaded('grade')),
            'received_qty' => $this->received_qty,
            'commercial_unit' => $this->commercial_unit,
            'commercial_qty' => $this->commercial_qty,
            'rate' => $this->rate,
            'batch_no' => $this->batch_no,
            'heat_no' => $this->heat_no,
            'heat_verified' => $this->heat_verified,
            'serial_no' => $this->serial_no,
            'location_id' => $this->location_id,
            'location' => LocationResource::make($this->whenLoaded('location')),
            'accepted_qty' => $this->accepted_qty,
            'rejected_qty' => $this->rejected_qty,
            'short_qty' => $this->short_qty,
            'inspected_by' => $this->inspected_by,
            'inspected_at' => $this->inspected_at?->toISOString(),
            'test_report_id' => $this->test_report_id,
            'stock_movement_id' => $this->stock_movement_id,
            'line_status' => $this->line_status,
            'remark' => $this->remark,
            'has_inspection_report' => $this->when(
                isset($this->inspection_reports_count),
                fn () => $this->inspection_reports_count > 0
            ),
            'has_approved_inspection_report' => $this->when(
                isset($this->approved_inspection_reports_count),
                fn () => $this->approved_inspection_reports_count > 0
            ),
        ];
    }
}
