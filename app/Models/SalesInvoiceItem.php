<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesInvoiceItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sales_invoice_items';

    protected $fillable = [
        'sales_invoice_id',
        'delivery_challan_item_id',
        'item_id',
        'uom_id',
        'qty',
        'rate',
        'challan_rate',
        'discount_percent',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'line_total',
        'item_remark',
    ];

    protected $casts = [
        'sales_invoice_id' => 'integer',
        'delivery_challan_item_id' => 'integer',
        'item_id' => 'integer',
        'uom_id' => 'integer',
        'qty' => 'decimal:4',
        'rate' => 'decimal:4',
        'challan_rate' => 'decimal:4',
        'discount_percent' => 'decimal:4',
        'discount_amount' => 'decimal:4',
        'tax_percent' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'line_total' => 'decimal:4',
    ];

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    public function deliveryChallanItem(): BelongsTo
    {
        return $this->belongsTo(DeliveryChallanItem::class);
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
        return $this->hasMany(SalesInvoiceItemStock::class);
    }
}
