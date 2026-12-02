<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CuttingJob extends Model
{
    use SoftDeletes;

    protected $table = 'cutting_jobs';

    const STATUS_PENDING = 0;
    const STATUS_IN_PROGRESS = 1;
    const STATUS_COMPLETED = 2;

    protected $fillable = [
        'job_card_id',
        'raw_item_id',
        'store_location_id',
        'issued_qty',
        'cut_qty',
        'end_piece_qty',
        'returned_qty',
        'status',
        'stock_movement_id',
        'return_stock_movement_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'job_card_id' => 'integer',
        'raw_item_id' => 'integer',
        'store_location_id' => 'integer',
        'issued_qty' => 'decimal:3',
        'cut_qty' => 'decimal:3',
        'end_piece_qty' => 'decimal:3',
        'returned_qty' => 'decimal:3',
        'status' => 'integer',
        'stock_movement_id' => 'integer',
        'return_stock_movement_id' => 'integer',
    ];

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function rawItem(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'raw_item_id');
    }

    public function storeLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'store_location_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(CuttingLog::class);
    }
}
