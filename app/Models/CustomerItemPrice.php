<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerItemPrice extends Model
{
    use SoftDeletes;

    protected $table = 'customer_item_prices';

    protected $fillable = [
        'party_id',
        'item_id',
        'rate',
        'effective_from',
        'remark',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'party_id' => 'integer',
        'item_id' => 'integer',
        'rate' => 'decimal:4',
        'effective_from' => 'date:Y-m-d',
        'next_effective_from' => 'date:Y-m-d',
    ];

    // The history keeps its names after a customer or item is deleted.
    public function party(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'party_id')->withTrashed();
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id')->withTrashed();
    }
}
