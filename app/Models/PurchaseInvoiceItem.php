<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseInvoiceItem extends Model
{
    use SoftDeletes;

    protected $table = 'purchase_invoice_items';

    protected $fillable = [
        'purchase_invoice_id',
        'grn_item_id',
        'item_id',
        'uom_id',
        'qty',
        'rate',
        'grn_rate',
        'discount_percent',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'line_total',
        'item_remark',
    ];

    protected $casts = [
        'purchase_invoice_id' => 'integer',
        'grn_item_id' => 'integer',
        'item_id' => 'integer',
        'uom_id' => 'integer',
        'qty' => 'decimal:4',
        'rate' => 'decimal:4',
        'grn_rate' => 'decimal:4',
        'discount_percent' => 'decimal:4',
        'discount_amount' => 'decimal:4',
        'tax_percent' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'line_total' => 'decimal:4',
    ];

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class);
    }

    public function grnItem(): BelongsTo
    {
        return $this->belongsTo(GrnItem::class);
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
