<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerItemPriceResource extends JsonResource
{
    public function toArray($request): array
    {
        // Dates are the user's calendar days; the app itself runs on UTC.
        $today = now('Asia/Kolkata')->toDateString();
        $from = $this->effective_from->toDateString();
        $next = $this->next_effective_from?->toDateString();

        return [
            'id' => $this->id,
            'party_id' => $this->party_id,
            'party_name' => $this->party?->party_name,
            'item_id' => $this->item_id,
            'item_code' => $this->item?->item_code,
            'item_name' => $this->item?->item_name,
            'rate' => $this->rate,
            'effective_from' => $from,
            'effective_to' => $this->next_effective_from?->copy()->subDay()->toDateString(),
            'price_status' => match (true) {
                $from > $today => 'upcoming',
                $next === null || $next > $today => 'current',
                default => 'old',
            },
            // Only the newest entry can be edited or deleted.
            'is_latest' => $next === null,
            'remark' => $this->remark,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
