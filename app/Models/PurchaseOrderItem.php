<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseOrderItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'purchase_order_items';

    protected $fillable = [
        'purchase_order_id',
        'supplier_quotation_item_id',
        'purchase_enquiry_item_id',
        'item_id',
        'ordered_qty',
        'received_qty',
        'uom_id',
        'rate',
        'discount_percent',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'line_total',
        'delivery_date',
        'remarks',
    ];

    protected $casts = [
        'purchase_order_id' => 'integer',
        'supplier_quotation_item_id' => 'integer',
        'purchase_enquiry_item_id' => 'integer',
        'item_id' => 'integer',
        'ordered_qty' => 'decimal:4',
        'received_qty' => 'decimal:4',
        'uom_id' => 'integer',
        'rate' => 'decimal:4',
        'discount_percent' => 'decimal:4',
        'discount_amount' => 'decimal:4',
        'tax_percent' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'line_total' => 'decimal:4',
        'delivery_date' => 'date',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function supplierQuotationItem(): BelongsTo
    {
        return $this->belongsTo(SupplierQuotationItem::class);
    }

    public function purchaseEnquiryItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseEnquiryItem::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }
}
