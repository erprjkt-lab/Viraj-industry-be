<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemCosting extends Model
{
    use SoftDeletes;

    protected $table = 'item_costings';

    protected $fillable = [
        'item_id',
        'batch',
        'casting_price',
        'total_cost',
        'difference',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'batch' => 'decimal:3',
        'casting_price' => 'decimal:2',
        'total_cost' => 'decimal:6',
        'difference' => 'decimal:6',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemCostingItem::class, 'costing_id');
    }
}
