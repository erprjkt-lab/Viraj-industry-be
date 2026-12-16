<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemCostingItem extends Model
{
    use SoftDeletes;

    protected $table = 'item_costing_items';

    protected $fillable = [
        'costing_id',
        'material_name',
        'formula_type',
        'rate',
        'rate2',
        'batch',
        'use_material',
        'costing',
        'sequence_no',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'costing_id' => 'integer',
        'rate' => 'decimal:3',
        'rate2' => 'decimal:3',
        'batch' => 'decimal:3',
        'use_material' => 'decimal:3',
        'costing' => 'decimal:6',
        'sequence_no' => 'integer',
    ];

    public function itemCosting(): BelongsTo
    {
        return $this->belongsTo(ItemCosting::class, 'costing_id');
    }
}
