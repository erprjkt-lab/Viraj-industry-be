<?php

namespace App\Http\Resources\Reports;

use App\Models\StockMovement;
use Illuminate\Http\Resources\Json\JsonResource;

class StockLedgerReportResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'transaction_date' => $this->transaction_date?->toDateTimeString(),
            'transaction_type' => $this->transaction_type,
            'transaction_label' => StockMovement::TYPE_LABELS[$this->transaction_type] ?? 'Unknown',
            'direction' => $this->in_out === StockMovement::IN ? 'IN' : 'OUT',
            'item_id' => $this->item_id,
            'item_code' => $this->item?->item_code,
            'item_name' => $this->item?->item_name,
            'location_id' => $this->location_id,
            'location_name' => $this->location?->name,
            'batch_no' => $this->batch_no,
            'heat_no' => $this->heat_no,
            'serial_no' => $this->serial_no,
            'quantity' => (float) $this->quantity,
            'rate' => $this->rate !== null ? (float) $this->rate : null,
            'trans_id' => $this->trans_id,
            'trans_item_id' => $this->trans_item_id,
        ];
    }
}
