<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One item a heat was poured into, with its heat code and mould boxes. */
class FurnaceLogItemLine extends Model
{
    protected $table = 'furnace_log_item_lines';

    protected $fillable = [
        'furnace_log_item_id',
        'item_id',
        'heat_code',
        'mould_box_nos',
        'sequence_no',
    ];

    protected $casts = [
        'furnace_log_item_id' => 'integer',
        'item_id' => 'integer',
        'sequence_no' => 'integer',
    ];

    public function heat(): BelongsTo
    {
        return $this->belongsTo(FurnaceLogItem::class, 'furnace_log_item_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }
}
