<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesQuotation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sales_quotations';

    const STATUS_SENT = 'SENT';
    const STATUS_ACCEPTED = 'ACCEPTED';
    const STATUS_REJECTED = 'REJECTED';
    const STATUS_EXPIRED = 'EXPIRED';
    const STATUS_REVISED = 'REVISED';
    const STATUS_COMPLETE = 'COMPLETE';

    const STATUSES = [
        self::STATUS_SENT,
        self::STATUS_ACCEPTED,
        self::STATUS_REJECTED,
        self::STATUS_EXPIRED,
        self::STATUS_REVISED,
        self::STATUS_COMPLETE,
    ];

    const LOCKED_STATUSES = [
        self::STATUS_ACCEPTED,
        self::STATUS_REJECTED,
        self::STATUS_REVISED,
    ];

    protected $fillable = [
        'quotation_number',
        'sales_enquiry_id',
        'party_id',
        'party_state_code',
        'gstin',
        'gst_type',
        'quotation_date',
        'valid_until',
        'revision_no',
        'previous_quotation_id',
        'status',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'sales_enquiry_id' => 'integer',
        'party_id' => 'integer',
        'quotation_date' => 'date',
        'valid_until' => 'date',
        'revision_no' => 'integer',
        'previous_quotation_id' => 'integer',
    ];

    public function salesEnquiry(): BelongsTo
    {
        return $this->belongsTo(SalesEnquiry::class);
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'party_id');
    }

    public function previousQuotation(): BelongsTo
    {
        return $this->belongsTo(SalesQuotation::class, 'previous_quotation_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesQuotationItem::class);
    }
}
