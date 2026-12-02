<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesEnquiryItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sales_enquiry_items';

    const FEASIBLE_PENDING = 'PENDING';
    const FEASIBLE_FEASIBLE = 'FEASIBLE';
    const FEASIBLE_NOT_FEASIBLE = 'NOT_FEASIBLE';

    const FEASIBLE_STATUSES = [
        self::FEASIBLE_PENDING,
        self::FEASIBLE_FEASIBLE,
        self::FEASIBLE_NOT_FEASIBLE,
    ];

    const STATUS_OPEN = 'OPEN';
    const STATUS_QUOTED = 'QUOTED';
    const STATUS_CLOSED = 'CLOSED';

    protected $fillable = [
        'sales_enquiry_id',
        'item_id',
        'uom_id',
        'qty',
        'annual_volume',
        'drawing_no',
        'process_route',
        'fg_weight',
        'gross_weight',
        'drawing_received',
        'feasible_status',
        'item_remark',
        'status',
    ];

    protected $casts = [
        'sales_enquiry_id' => 'integer',
        'item_id' => 'integer',
        'uom_id' => 'integer',
        'qty' => 'decimal:4',
        'annual_volume' => 'decimal:4',
        'fg_weight' => 'decimal:4',
        'gross_weight' => 'decimal:4',
        'drawing_received' => 'boolean',
    ];

    public function salesEnquiry(): BelongsTo
    {
        return $this->belongsTo(SalesEnquiry::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(Uom::class);
    }
}
