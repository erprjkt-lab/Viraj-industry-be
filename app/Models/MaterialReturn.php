<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaterialReturn extends Model
{
    use SoftDeletes;

    protected $table = 'material_returns';

    protected $fillable = [
        'job_card_bom_requirement_id',
        'store_location_id',
        'batch_no',
        'heat_no',
        'returned_qty',
        'return_date',
        'returned_by',
        'stock_movement_id',
    ];

    protected $casts = [
        'job_card_bom_requirement_id' => 'integer',
        'store_location_id' => 'integer',
        'returned_qty' => 'decimal:3',
        'return_date' => 'date',
        'returned_by' => 'integer',
        'stock_movement_id' => 'integer',
    ];

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(JobCardBomRequirement::class, 'job_card_bom_requirement_id');
    }

    public function storeLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'store_location_id');
    }

    public function returnedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'returned_by');
    }
}
