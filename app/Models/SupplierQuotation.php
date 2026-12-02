<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierQuotation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'supplier_quotations';

    const STATUS_RECEIVED = 'RECEIVED';
    const STATUS_SELECTED = 'SELECTED';
    const STATUS_NOT_SELECTED = 'NOT_SELECTED';

    const STATUSES = [
        self::STATUS_RECEIVED,
        self::STATUS_SELECTED,
        self::STATUS_NOT_SELECTED,
    ];

    protected $fillable = [
        'purchase_enquiry_id',
        'purchase_enquiry_supplier_id',
        'quotation_number',
        'quotation_date',
        'valid_until',
        'currency_id',
        'payment_terms',
        'delivery_terms',
        'freight_amount',
        'other_charges',
        'total_amount',
        'status',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'purchase_enquiry_id' => 'integer',
        'purchase_enquiry_supplier_id' => 'integer',
        'quotation_date' => 'date',
        'valid_until' => 'date',
        'currency_id' => 'integer',
        'freight_amount' => 'decimal:4',
        'other_charges' => 'decimal:4',
        'total_amount' => 'decimal:4',
    ];

    public function purchaseEnquiry(): BelongsTo
    {
        return $this->belongsTo(PurchaseEnquiry::class);
    }

    public function purchaseEnquirySupplier(): BelongsTo
    {
        return $this->belongsTo(PurchaseEnquirySupplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierQuotationItem::class);
    }
}
