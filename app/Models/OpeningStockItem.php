<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OpeningStockItem extends Model
{
    use SoftDeletes;

    protected $table = 'opening_stock_items';

    protected $fillable = [
        'opening_stock_id',
        'item_id',
        'location_id',
        'batch_no',
        'heat_no',
        'serial_no',
        'qty',
        'rate',
        'remarks',
        'stock_movement_id',
    ];

    protected $casts = [
        'opening_stock_id' => 'integer',
        'item_id' => 'integer',
        'location_id' => 'integer',
        'qty' => 'decimal:3',
        'rate' => 'decimal:2',
        'stock_movement_id' => 'integer',
    ];

    public function openingStock(): BelongsTo
    {
        return $this->belongsTo(OpeningStock::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }
}
