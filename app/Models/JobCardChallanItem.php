<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobCardChallanItem extends Model
{
    use SoftDeletes;

    protected $table = 'job_card_challan_items';

    protected $fillable = [
        'challan_id',
        'challan_request_id',
        'job_card_id',
        'process_id',
        'is_rework',
        'dispatched_qty',
        'received_qty',
        'rejected_qty',
        'weight',
        'rate',
    ];

    protected $casts = [
        'challan_id' => 'integer',
        'challan_request_id' => 'integer',
        'job_card_id' => 'integer',
        'process_id' => 'integer',
        'is_rework' => 'boolean',
        'dispatched_qty' => 'decimal:3',
        'received_qty' => 'decimal:3',
        'rejected_qty' => 'decimal:3',
        'weight' => 'decimal:3',
        'rate' => 'decimal:2',
    ];

    public function challan(): BelongsTo
    {
        return $this->belongsTo(JobCardChallan::class, 'challan_id');
    }

    public function challanRequest(): BelongsTo
    {
        return $this->belongsTo(JobCardChallanRequest::class, 'challan_request_id');
    }

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }
}
