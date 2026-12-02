<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierQuotationItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'supplier_quotation_items';

    protected $fillable = [
        'supplier_quotation_id',
        'purchase_enquiry_item_id',
        'item_id',
        'quoted_qty',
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
        'supplier_quotation_id' => 'integer',
        'purchase_enquiry_item_id' => 'integer',
        'item_id' => 'integer',
        'quoted_qty' => 'decimal:4',
        'uom_id' => 'integer',
        'rate' => 'decimal:4',
        'discount_percent' => 'decimal:4',
        'discount_amount' => 'decimal:4',
        'tax_percent' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'line_total' => 'decimal:4',
        'delivery_date' => 'date',
    ];

    public function supplierQuotation(): BelongsTo
    {
        return $this->belongsTo(SupplierQuotation::class);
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
