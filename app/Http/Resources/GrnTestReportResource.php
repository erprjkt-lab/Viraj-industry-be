<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class GrnTestReportResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'grn_item_id' => $this->grn_item_id,
            'batch_no' => $this->batch_no,
            'heat_no' => $this->heat_no,
            'testing_agency' => $this->testing_agency,
            'test_type' => $this->test_type,
            'sample_qty' => $this->sample_qty,
            'test_report_no' => $this->test_report_no,
            'test_result' => $this->test_result,
            'inspector_name' => $this->inspector_name,
            'certificate_file' => $this->certificate_file,
            'approved_by' => $this->approved_by,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
