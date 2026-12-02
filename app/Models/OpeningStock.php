<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OpeningStock extends Model
{
    use SoftDeletes;

    protected $table = 'opening_stocks';

    protected $fillable = [
        'entry_number',
        'entry_date',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'entry_date' => 'date',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OpeningStockItem::class);
    }
}
