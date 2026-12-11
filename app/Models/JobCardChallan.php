<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobCardChallan extends Model
{
    use SoftDeletes;

    protected $table = 'job_card_challans';

    const STATUS_OPEN = 0;
    const STATUS_RECEIVED = 1;
    const STATUS_CLOSED = 2;

    protected $fillable = [
        'challan_number',
        'challan_date',
        'destination_party_id',
        'vehicle_no',
        'transport_mode',
        'status',
    ];

    protected $casts = [
        'challan_date' => 'date',
        'destination_party_id' => 'integer',
        'status' => 'integer',
    ];

    public function destinationParty(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'destination_party_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(JobCardChallanItem::class, 'challan_id');
    }
}
