<?php

namespace App\Http\Resources\Reports;

use App\Models\JobCard;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class JobCardStatusReportResource extends JsonResource
{
    private const STATUS_LABELS = [
        JobCard::STATUS_DRAFT => 'Draft',
        JobCard::STATUS_IN_PROGRESS => 'In Progress',
        JobCard::STATUS_ON_HOLD => 'On Hold',
        JobCard::STATUS_COMPLETED => 'Completed',
        JobCard::STATUS_CLOSED => 'Closed',
    ];

    public function toArray($request): array
    {
        $isOpen = ! in_array($this->status, [JobCard::STATUS_COMPLETED, JobCard::STATUS_CLOSED], true);
        $isOverdue = $isOpen && $this->target_date !== null
            && Carbon::parse($this->target_date)->startOfDay()->lt(now()->startOfDay());

        return [
            'id' => $this->id,
            'job_card_number' => $this->job_card_number,
            'job_card_date' => $this->job_card_date?->toDateString(),
            'target_date' => $this->target_date?->toDateString(),
            'status' => $this->status,
            'status_label' => self::STATUS_LABELS[$this->status] ?? 'Unknown',
            'is_overdue' => $isOverdue,
            'days_overdue' => $isOverdue ? (int) Carbon::parse($this->target_date)->diffInDays(now()) : 0,
            'item_id' => $this->item_id,
            'item_code' => $this->item?->item_code,
            'item_name' => $this->item?->item_name,
            'party_id' => $this->party_id,
            'party_name' => $this->party?->party_name,
            'current_process' => $this->currentProcess?->process_name,
            'ordered_qty' => $this->ordered_qty !== null ? (float) $this->ordered_qty : null,
            'manufacturing_route' => $this->manufacturing_route,
        ];
    }
}
