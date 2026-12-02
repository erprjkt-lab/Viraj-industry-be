<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobCardChallanRequest extends Model
{
    use SoftDeletes;

    protected $table = 'job_card_challan_requests';

    const STATUS_PENDING = 0;
    const STATUS_FULFILLED = 1;

    protected $fillable = [
        'job_card_id',
        'process_id',
        'is_rework',
        'requested_qty',
        'dispatched_qty',
        'consumed_qty',
        'status',
        'requested_by',
        'requested_at',
    ];

    protected $casts = [
        'job_card_id' => 'integer',
        'process_id' => 'integer',
        'is_rework' => 'boolean',
        'requested_qty' => 'decimal:3',
        'dispatched_qty' => 'decimal:3',
        'consumed_qty' => 'decimal:3',
        'status' => 'integer',
        'requested_by' => 'integer',
        'requested_at' => 'datetime',
    ];

    protected $appends = ['pending_qty'];

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function requestedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'requested_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(JobCardChallanItem::class, 'challan_request_id');
    }

    public function getPendingQtyAttribute(): string
    {
        $pending = (float) $this->requested_qty - (float) $this->dispatched_qty - (float) $this->consumed_qty;

        return number_format(max($pending, 0), 3, '.', '');
    }
}
