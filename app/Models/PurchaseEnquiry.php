<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseEnquiry extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'purchase_enquiries';

    const PRIORITY_LOW = 'LOW';
    const PRIORITY_NORMAL = 'NORMAL';
    const PRIORITY_HIGH = 'HIGH';
    const PRIORITY_URGENT = 'URGENT';

    const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_NORMAL,
        self::PRIORITY_HIGH,
        self::PRIORITY_URGENT,
    ];

    const STATUS_SENT = 'SENT';
    const STATUS_PARTIALLY_RESPONDED = 'PARTIALLY_RESPONDED';
    const STATUS_RESPONDED = 'RESPONDED';
    const STATUS_COMPARISON_PENDING = 'COMPARISON_PENDING';
    const STATUS_SUPPLIER_SELECTED = 'SUPPLIER_SELECTED';
    const STATUS_PO_CREATED = 'PO_CREATED';
    const STATUS_CLOSED = 'CLOSED';
    const STATUS_CANCELLED = 'CANCELLED';

    const STATUSES = [
        self::STATUS_SENT,
        self::STATUS_PARTIALLY_RESPONDED,
        self::STATUS_RESPONDED,
        self::STATUS_COMPARISON_PENDING,
        self::STATUS_SUPPLIER_SELECTED,
        self::STATUS_PO_CREATED,
        self::STATUS_CLOSED,
        self::STATUS_CANCELLED,
    ];

    const EDITABLE_STATUSES = [
        self::STATUS_SENT,
        self::STATUS_PARTIALLY_RESPONDED,
        self::STATUS_RESPONDED,
        self::STATUS_COMPARISON_PENDING,
    ];

    const LOCKED_STATUSES = [
        self::STATUS_SUPPLIER_SELECTED,
        self::STATUS_PO_CREATED,
        self::STATUS_CLOSED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'enquiry_number',
        'enquiry_date',
        'enquiry_due_date',
        'priority',
        'status',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'enquiry_date' => 'date',
        'enquiry_due_date' => 'date',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseEnquiryItem::class);
    }

    public function suppliers(): HasMany
    {
        return $this->hasMany(PurchaseEnquirySupplier::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
