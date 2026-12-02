<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockTransferItem extends Model
{
    use SoftDeletes;

    protected $table = 'stock_transfer_items';

    protected $fillable = [
        'stock_transfer_id',
        'item_id',
        'batch_no',
        'heat_no',
        'serial_no',
        'qty',
        'remarks',
        'stock_movement_out_id',
        'stock_movement_in_id',
    ];

    protected $casts = [
        'stock_transfer_id' => 'integer',
        'item_id' => 'integer',
        'qty' => 'decimal:3',
        'stock_movement_out_id' => 'integer',
        'stock_movement_in_id' => 'integer',
    ];

    public function stockTransfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }
}
