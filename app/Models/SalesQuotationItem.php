<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesQuotationItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sales_quotation_items';

    protected $fillable = [
        'sales_quotation_id',
        'sales_enquiry_item_id',
        'item_id',
        'uom_id',
        'qty',
        'rate',
        'tool_cost',
        'gauge_cost',
        'sample_cost',
        'discount_percent',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'line_total',
        'delivery_time',
        'drawing_rev_no',
        'item_remark',
    ];

    protected $casts = [
        'sales_quotation_id' => 'integer',
        'sales_enquiry_item_id' => 'integer',
        'item_id' => 'integer',
        'uom_id' => 'integer',
        'qty' => 'decimal:4',
        'rate' => 'decimal:4',
        'tool_cost' => 'decimal:4',
        'gauge_cost' => 'decimal:4',
        'sample_cost' => 'decimal:4',
        'discount_percent' => 'decimal:4',
        'discount_amount' => 'decimal:4',
        'tax_percent' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'line_total' => 'decimal:4',
    ];

    public function salesQuotation(): BelongsTo
    {
        return $this->belongsTo(SalesQuotation::class);
    }

    public function salesEnquiryItem(): BelongsTo
    {
        return $this->belongsTo(SalesEnquiryItem::class);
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
