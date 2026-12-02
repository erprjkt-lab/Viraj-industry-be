<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sales_orders';

    const STATUS_DRAFT = 'DRAFT';
    const STATUS_CONFIRMED = 'CONFIRMED';
    const STATUS_CLOSED = 'CLOSED';
    const STATUS_CANCELLED = 'CANCELLED';

    const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_CONFIRMED,
        self::STATUS_CLOSED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'order_number',
        'sales_quotation_id',
        'party_id',
        'party_state_code',
        'gstin',
        'gst_type',
        'order_date',
        'customer_po_no',
        'customer_po_date',
        'status',
        'approved_by',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'sales_quotation_id' => 'integer',
        'party_id' => 'integer',
        'order_date' => 'date',
        'customer_po_date' => 'date',
        'approved_by' => 'integer',
    ];

    public function salesQuotation(): BelongsTo
    {
        return $this->belongsTo(SalesQuotation::class);
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'party_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }
}
