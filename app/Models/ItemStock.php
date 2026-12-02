<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemStock extends Model
{
    const CREATED_AT = null;

    protected $table = 'item_stocks';

    protected $fillable = [
        'item_id',
        'location_id',
        'batch_no',
        'heat_no',
        'serial_no',
        'qty',
        'avg_rate',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'location_id' => 'integer',
        'qty' => 'decimal:3',
        'avg_rate' => 'decimal:2',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }
}
