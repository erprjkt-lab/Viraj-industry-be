<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemBom extends Model
{
    use SoftDeletes;

    protected $table = 'item_bom';

    protected $fillable = [
        'item_id',
        'component_item_id',
        'quantity_per_unit',
        'uom_id',
        'scrap_allowance_percent',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'component_item_id' => 'integer',
        'quantity_per_unit' => 'decimal:4',
        'uom_id' => 'integer',
        'scrap_allowance_percent' => 'decimal:2',
        'status' => 'integer',
    ];

    public function item()
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function component()
    {
        return $this->belongsTo(ItemMaster::class, 'component_item_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class);
    }
}
