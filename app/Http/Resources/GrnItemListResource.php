<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class GrnItemListResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'grn_id' => $this->grn_id,
            'grn_no' => $this->grn_no,
            'grn_date' => $this->grn_date,
            'supplier_id' => $this->supplier_id,
            'supplier_name' => $this->supplier_name,
            'po_item_id' => $this->po_item_id,
            'po_number' => $this->po_number,
            'item_id' => $this->item_id,
            'item_code' => $this->item_code,
            'item_name' => $this->item_name,
            'item_type' => $this->item_type,
            'grade_id' => $this->grade_id,
            'material_grade' => $this->material_grade,
            'received_qty' => $this->received_qty,
            'commercial_unit' => $this->commercial_unit,
            'commercial_qty' => $this->commercial_qty,
            'rate' => $this->rate,
            'batch_no' => $this->batch_no,
            'heat_no' => $this->heat_no,
            'heat_verified' => $this->heat_verified,
            'serial_no' => $this->serial_no,
            'location_id' => $this->location_id,
            'location_code' => $this->location_code,
            'location_name' => $this->location_name,
            'accepted_qty' => $this->accepted_qty,
            'billed_qty' => $this->billed_qty,
            'rejected_qty' => $this->rejected_qty,
            'short_qty' => $this->short_qty,
            'inspected_by' => $this->inspected_by,
            'inspected_at' => $this->inspected_at?->toISOString(),
            'test_report_id' => $this->test_report_id,
            'stock_movement_id' => $this->stock_movement_id,
            'line_status' => $this->line_status,
            'remark' => $this->remark,
            'has_inspection_report' => (bool) $this->has_inspection_report,
            'has_approved_inspection_report' => (bool) $this->has_approved_inspection_report,
        ];
    }
}
