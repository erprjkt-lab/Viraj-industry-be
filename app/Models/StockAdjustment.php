<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockAdjustment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'stock_adjustments';

    const REASON_PHYSICAL_COUNT = 'PHYSICAL_COUNT';
    const REASON_DAMAGE = 'DAMAGE';
    const REASON_EXPIRY = 'EXPIRY';
    const REASON_OTHER = 'OTHER';

    const REASONS = [
        self::REASON_PHYSICAL_COUNT,
        self::REASON_DAMAGE,
        self::REASON_EXPIRY,
        self::REASON_OTHER,
    ];

    const STATUS_PENDING_APPROVAL = 'PENDING_APPROVAL';
    const STATUS_APPROVED = 'APPROVED';

    const STATUSES = [
        self::STATUS_PENDING_APPROVAL,
        self::STATUS_APPROVED,
    ];

    protected $fillable = [
        'adjustment_number',
        'adjustment_date',
        'location_id',
        'reason',
        'status',
        'remarks',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'adjustment_date' => 'date',
        'location_id' => 'integer',
        'approved_by' => 'integer',
        'approved_at' => 'datetime',
    ];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }
}
