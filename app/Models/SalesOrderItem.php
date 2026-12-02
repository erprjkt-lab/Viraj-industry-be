<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesOrderItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sales_order_items';

    protected $fillable = [
        'sales_order_id',
        'sales_quotation_item_id',
        'item_id',
        'uom_id',
        'qty',
        'dispatch_qty',
        'rate',
        'quoted_rate',
        'discount_percent',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'line_total',
        'committed_date',
        'item_remark',
    ];

    protected $casts = [
        'sales_order_id' => 'integer',
        'sales_quotation_item_id' => 'integer',
        'item_id' => 'integer',
        'uom_id' => 'integer',
        'qty' => 'decimal:4',
        'dispatch_qty' => 'decimal:4',
        'rate' => 'decimal:4',
        'quoted_rate' => 'decimal:4',
        'discount_percent' => 'decimal:4',
        'discount_amount' => 'decimal:4',
        'tax_percent' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'line_total' => 'decimal:4',
        'committed_date' => 'date',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function salesQuotationItem(): BelongsTo
    {
        return $this->belongsTo(SalesQuotationItem::class);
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
