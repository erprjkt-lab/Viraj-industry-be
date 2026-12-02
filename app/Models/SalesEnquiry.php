<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesEnquiry extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sales_enquiries';

    const STATUS_OPEN = 'OPEN';
    const STATUS_QUOTED = 'QUOTED';
    const STATUS_CLOSED = 'CLOSED';

    const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_QUOTED,
        self::STATUS_CLOSED,
    ];

    protected $fillable = [
        'enquiry_number',
        'enquiry_date',
        'party_id',
        'ref_by',
        'ref_no',
        'status',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'enquiry_date' => 'date',
        'party_id' => 'integer',
    ];

    public function party(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'party_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesEnquiryItem::class);
    }
}
