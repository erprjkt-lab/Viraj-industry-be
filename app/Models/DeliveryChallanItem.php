<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryChallanItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'delivery_challan_items';

    protected $fillable = [
        'delivery_challan_id',
        'sales_order_item_id',
        'item_id',
        'uom_id',
        'dispatch_qty',
        'rate',
        'order_rate',
        'discount_percent',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'line_total',
        'billed_qty',
        'item_remark',
    ];

    protected $casts = [
        'delivery_challan_id' => 'integer',
        'sales_order_item_id' => 'integer',
        'item_id' => 'integer',
        'uom_id' => 'integer',
        'dispatch_qty' => 'decimal:4',
        'rate' => 'decimal:4',
        'order_rate' => 'decimal:4',
        'discount_percent' => 'decimal:4',
        'discount_amount' => 'decimal:4',
        'tax_percent' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'line_total' => 'decimal:4',
        'billed_qty' => 'decimal:4',
    ];

    public function deliveryChallan(): BelongsTo
    {
        return $this->belongsTo(DeliveryChallan::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(Uom::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(DeliveryChallanItemStock::class);
    }
}
