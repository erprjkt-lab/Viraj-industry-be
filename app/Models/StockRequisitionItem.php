<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockRequisitionItem extends Model
{
    use SoftDeletes;

    protected $table = 'stock_requisition_items';

    protected $fillable = [
        'stock_requisition_id',
        'item_id',
        'required_qty',
        'uom_id',
        'pending_qty',
        'remarks',
    ];

    protected $casts = [
        'stock_requisition_id' => 'integer',
        'item_id' => 'integer',
        'required_qty' => 'decimal:4',
        'uom_id' => 'integer',
        'pending_qty' => 'decimal:4',
    ];

    public function stockRequisition(): BelongsTo
    {
        return $this->belongsTo(StockRequisition::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(StockIssue::class);
    }
}
