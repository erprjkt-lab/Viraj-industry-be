<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryChallanItemStock extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'delivery_challan_item_stocks';

    protected $fillable = [
        'delivery_challan_item_id',
        'location_id',
        'batch_no',
        'heat_no',
        'serial_no',
        'qty',
        'stock_movement_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'delivery_challan_item_id' => 'integer',
        'location_id' => 'integer',
        'qty' => 'decimal:4',
        'stock_movement_id' => 'integer',
    ];

    public function deliveryChallanItem(): BelongsTo
    {
        return $this->belongsTo(DeliveryChallanItem::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class);
    }
}
