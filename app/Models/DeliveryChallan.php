<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryChallan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'delivery_challans';

    const STATUS_DISPATCHED = 'DISPATCHED';
    const STATUS_CANCELLED = 'CANCELLED';

    const STATUSES = [
        self::STATUS_DISPATCHED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'challan_number',
        'party_id',
        'party_state_code',
        'gstin',
        'gst_type',
        'challan_date',
        'vehicle_no',
        'lr_no',
        'lr_date',
        'transporter_name',
        'status',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'party_id' => 'integer',
        'challan_date' => 'date',
        'lr_date' => 'date',
    ];

    public function party(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'party_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryChallanItem::class);
    }
}
