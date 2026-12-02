<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockAdjustmentItem extends Model
{
    use SoftDeletes;

    protected $table = 'stock_adjustment_items';

    protected $fillable = [
        'stock_adjustment_id',
        'item_id',
        'batch_no',
        'heat_no',
        'serial_no',
        'system_qty',
        'physical_qty',
        'variance_qty',
        'remarks',
    ];

    protected $casts = [
        'stock_adjustment_id' => 'integer',
        'item_id' => 'integer',
        'system_qty' => 'decimal:3',
        'physical_qty' => 'decimal:3',
        'variance_qty' => 'decimal:3',
    ];

    public function stockAdjustment(): BelongsTo
    {
        return $this->belongsTo(StockAdjustment::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }
}
