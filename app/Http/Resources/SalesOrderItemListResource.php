<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SalesOrderItemListResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'sales_order_id' => $this->sales_order_id,
            'order_number' => $this->order_number,
            'order_date' => $this->order_date,
            'order_status' => $this->order_status,
            'party_id' => $this->party_id,
            'party_name' => $this->party_name,
            'sales_quotation_item_id' => $this->sales_quotation_item_id,
            'item_id' => $this->item_id,
            'item_code' => $this->item_code,
            'item_name' => $this->item_name,
            'item_type' => $this->item_type,
            'uom_id' => $this->uom_id,
            'uom_name' => $this->uom_name,
            'uom_code' => $this->uom_code,
            'qty' => $this->qty,
            'rate' => $this->rate,
            'quoted_rate' => $this->quoted_rate,
            'discount_percent' => $this->discount_percent,
            'discount_amount' => $this->discount_amount,
            'tax_percent' => $this->tax_percent,
            'tax_amount' => $this->tax_amount,
            'line_total' => $this->line_total,
            'committed_date' => $this->committed_date,
            'item_remark' => $this->item_remark,
            $this->mergeWhen(isset($this->produced_qty), fn () => [
                'job_card_qty' => round((float) $this->job_card_qty, 3),
                'not_started_qty' => round(max((float) $this->qty - (float) $this->job_card_qty, 0), 3),
                // Still to be put on a new job card.
                'remaining_qty' => round(max((float) $this->qty - (float) $this->covered_qty, 0), 3),
                'produced_qty' => round((float) $this->produced_qty, 3),
                'pending_qty' => round(max((float) $this->qty - (float) $this->produced_qty, 0), 3),
            ]),
        ];
    }
}
