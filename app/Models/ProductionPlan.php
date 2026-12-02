<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductionPlan extends Model
{
    use SoftDeletes;

    protected $table = 'production_plans';

    const STATUS_DRAFT = 0;
    const STATUS_PLANNED = 1;
    const STATUS_IN_PROGRESS = 2;
    const STATUS_COMPLETED = 3;

    protected $fillable = [
        'plan_number',
        'plan_date',
        'sales_order_line_id',
        'item_id',
        'planned_qty',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'plan_date' => 'date',
        'sales_order_line_id' => 'integer',
        'item_id' => 'integer',
        'planned_qty' => 'decimal:3',
        'status' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class);
    }

    public function jobCards(): HasMany
    {
        return $this->hasMany(JobCard::class, 'plan_id');
    }
}
