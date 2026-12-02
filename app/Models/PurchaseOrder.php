<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'purchase_orders';

    const STATUS_PENDING_APPROVAL = 'PENDING_APPROVAL';
    const STATUS_APPROVED = 'APPROVED';
    const STATUS_SENT = 'SENT';
    const STATUS_PARTIALLY_RECEIVED = 'PARTIALLY_RECEIVED';
    const STATUS_RECEIVED = 'RECEIVED';
    const STATUS_CLOSED = 'CLOSED';
    const STATUS_CANCELLED = 'CANCELLED';

    const STATUSES = [
        self::STATUS_PENDING_APPROVAL,
        self::STATUS_APPROVED,
        self::STATUS_SENT,
        self::STATUS_PARTIALLY_RECEIVED,
        self::STATUS_RECEIVED,
        self::STATUS_CLOSED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'po_number',
        'po_date',
        'supplier_id',
        'purchase_enquiry_id',
        'purchase_enquiry_supplier_id',
        'currency_id',
        'payment_terms',
        'delivery_terms',
        'freight_amount',
        'other_charges',
        'taxable_amount',
        'tax_amount',
        'net_amount',
        'status',
        'remarks',
        'created_by',
        'updated_by',
        'approved_by',
    ];

    protected $casts = [
        'po_date' => 'date',
        'supplier_id' => 'integer',
        'purchase_enquiry_id' => 'integer',
        'purchase_enquiry_supplier_id' => 'integer',
        'currency_id' => 'integer',
        'freight_amount' => 'decimal:4',
        'other_charges' => 'decimal:4',
        'taxable_amount' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'net_amount' => 'decimal:4',
        'approved_by' => 'integer',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'supplier_id');
    }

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
        return $this->hasMany(PurchaseOrderItem::class);
    }
}
