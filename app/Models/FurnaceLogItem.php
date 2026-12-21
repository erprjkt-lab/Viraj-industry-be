<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FurnaceLogItem extends Model
{
    use SoftDeletes;

    protected $table = 'furnace_log_items';

    protected $fillable = [
        'furnace_log_id',
        'sr_no',
        'item_id',
        'heat_code',
        'melting_scrap_pct',
        'melting_foundry_return_pct',
        'melting_ms_kg',
        'melting_c',
        'melting_si',
        'melting_mn',
        'furnace_temp',
        'ce_meter',
        'ce_c',
        'ce_si',
        'ce_h',
        'mould_box_nos',
        'remarks',
        'loading_time',
        'heating_time',
        'pouring_time',
        'sequence_no',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'furnace_log_id' => 'integer',
        'sr_no' => 'integer',
        'item_id' => 'integer',
        'melting_scrap_pct' => 'decimal:3',
        'melting_foundry_return_pct' => 'decimal:3',
        'melting_ms_kg' => 'decimal:3',
        'melting_c' => 'decimal:3',
        'melting_si' => 'decimal:3',
        'melting_mn' => 'decimal:3',
        'furnace_temp' => 'decimal:2',
        'ce_meter' => 'decimal:3',
        'ce_c' => 'decimal:3',
        'ce_si' => 'decimal:3',
        'ce_h' => 'decimal:3',
        'sequence_no' => 'integer',
    ];

    public function furnaceLog(): BelongsTo
    {
        return $this->belongsTo(FurnaceLog::class, 'furnace_log_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    /** The items this heat was poured into; item_id / heat_code / mould_box_nos above mirror the first. */
    public function lines(): HasMany
    {
        return $this->hasMany(FurnaceLogItemLine::class, 'furnace_log_item_id')->orderBy('sequence_no')->orderBy('id');
    }
}
