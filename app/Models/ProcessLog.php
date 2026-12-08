<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProcessLog extends Model
{
    use SoftDeletes;

    protected $table = 'process_logs';

    const TYPE_IN_HOUSE = 1;
    const TYPE_OUTSOURCED = 2;

    protected $fillable = [
        'job_card_id',
        'process_id',
        'previous_process_id',
        'performed_by_type',
        'processor_employee_id',
        'processor_party_id',
        'operator_id',
        'shift_id',
        'log_date',
        'ok_qty',
        'rejected_qty',
        'bypassed_qty',
        'inbound_challan_item_id',
        'inbound_rework_review_id',
        'is_rework',
        'received_doc_no',
        'weight_kg',
        'finished_weight_kg',
        'conversion_ratio',
        'production_seconds',
        'downtime_seconds',
        'remark',
    ];

    protected $casts = [
        'job_card_id' => 'integer',
        'process_id' => 'integer',
        'previous_process_id' => 'integer',
        'performed_by_type' => 'integer',
        'processor_employee_id' => 'integer',
        'processor_party_id' => 'integer',
        'operator_id' => 'integer',
        'shift_id' => 'integer',
        'log_date' => 'datetime',
        'ok_qty' => 'decimal:3',
        'rejected_qty' => 'decimal:3',
        'bypassed_qty' => 'decimal:3',
        'inbound_challan_item_id' => 'integer',
        'inbound_rework_review_id' => 'integer',
        'is_rework' => 'boolean',
        'weight_kg' => 'decimal:3',
        'finished_weight_kg' => 'decimal:3',
        'conversion_ratio' => 'decimal:4',
        'production_seconds' => 'integer',
        'downtime_seconds' => 'integer',
    ];

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function previousProcess(): BelongsTo
    {
        return $this->belongsTo(Process::class, 'previous_process_id');
    }

    public function processorEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'processor_employee_id');
    }

    public function processorParty(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'processor_party_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'operator_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function inboundChallanItem(): BelongsTo
    {
        return $this->belongsTo(JobCardChallanItem::class, 'inbound_challan_item_id');
    }

    public function inboundReworkReview(): BelongsTo
    {
        return $this->belongsTo(RejectionReview::class, 'inbound_rework_review_id');
    }
}
