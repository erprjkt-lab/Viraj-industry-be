<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class RejectionReview extends Model
{
    use SoftDeletes;

    protected $table = 'rejection_reviews';

    const DECISION_REJECT = 1;
    const DECISION_REWORK = 2;

    const ORIGIN_INHOUSE = 1;
    const ORIGIN_OUTSOURCE = 2;

    const STATUS_SUBMITTED = 0;
    const STATUS_APPROVED = 1;

    protected $fillable = [
        'rejection_id',
        'reviewed_qty',
        'decision',
        'reason_id',
        'origin_type',
        'machine_id',
        'vendor_id',
        'challan_item_id',
        'rework_process_id',
        'status',
        'reviewed_by',
        'approved_by',
        'approved_at',
        'remark',
    ];

    protected $casts = [
        'rejection_id' => 'integer',
        'reviewed_qty' => 'decimal:3',
        'decision' => 'integer',
        'reason_id' => 'integer',
        'origin_type' => 'integer',
        'machine_id' => 'integer',
        'vendor_id' => 'integer',
        'challan_item_id' => 'integer',
        'rework_process_id' => 'integer',
        'status' => 'integer',
        'reviewed_by' => 'integer',
        'approved_by' => 'integer',
        'approved_at' => 'datetime',
    ];

    public function rejection(): BelongsTo
    {
        return $this->belongsTo(Rejection::class);
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(RejectionReason::class, 'reason_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'machine_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'vendor_id');
    }

    public function challanItem(): BelongsTo
    {
        return $this->belongsTo(JobCardChallanItem::class, 'challan_item_id');
    }

    public function reworkProcess(): BelongsTo
    {
        return $this->belongsTo(Process::class, 'rework_process_id');
    }

    public function reviewedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reviewed_by');
    }

    public function approvedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by');
    }

    public function movement(): HasOne
    {
        return $this->hasOne(JobCardMovement::class, 'rejection_review_id');
    }

    public function reworkLog(): HasOne
    {
        return $this->hasOne(ProcessLog::class, 'inbound_rework_review_id');
    }
}
