<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseEnquirySupplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'purchase_enquiry_suppliers';

    const STATUS_PENDING = 'PENDING';
    const STATUS_SENT = 'SENT';
    const STATUS_RESPONDED = 'RESPONDED';
    const STATUS_DECLINED = 'DECLINED';
    const STATUS_NO_RESPONSE = 'NO_RESPONSE';
    const STATUS_SELECTED = 'SELECTED';
    const STATUS_NOT_SELECTED = 'NOT_SELECTED';

    const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_SENT,
        self::STATUS_RESPONDED,
        self::STATUS_DECLINED,
        self::STATUS_NO_RESPONSE,
        self::STATUS_SELECTED,
        self::STATUS_NOT_SELECTED,
    ];

    protected $fillable = [
        'purchase_enquiry_id',
        'supplier_id',
        'supplier_status',
        'sent_at',
        'response_received_at',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'purchase_enquiry_id' => 'integer',
        'supplier_id' => 'integer',
        'sent_at' => 'datetime',
        'response_received_at' => 'datetime',
    ];

    public function purchaseEnquiry(): BelongsTo
    {
        return $this->belongsTo(PurchaseEnquiry::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'supplier_id');
    }

    public function quotation(): HasOne
    {
        return $this->hasOne(SupplierQuotation::class);
    }
}
