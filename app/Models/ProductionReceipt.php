<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductionReceipt extends Model
{
    use SoftDeletes;

    protected $table = 'production_receipts';

    protected $fillable = [
        'job_card_id',
        'process_log_id',
        'item_id',
        'store_location_id',
        'received_qty',
        'received_at',
        'stock_movement_id',
    ];

    protected $casts = [
        'job_card_id' => 'integer',
        'process_log_id' => 'integer',
        'item_id' => 'integer',
        'store_location_id' => 'integer',
        'received_qty' => 'decimal:3',
        'received_at' => 'datetime',
        'stock_movement_id' => 'integer',
    ];

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function processLog(): BelongsTo
    {
        return $this->belongsTo(ProcessLog::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class);
    }

    public function storeLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'store_location_id');
    }
}
