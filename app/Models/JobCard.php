<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobCard extends Model
{
    use SoftDeletes;

    protected $table = 'job_cards';

    const ROUTE_STANDARD = 1;
    const ROUTE_REWORK = 2;
    const ROUTE_SAMPLE = 3;

    const STATUS_DRAFT = 0;
    const STATUS_IN_PROGRESS = 1;
    const STATUS_ON_HOLD = 2;
    const STATUS_COMPLETED = 3;
    const STATUS_CLOSED = 4;

    protected $fillable = [
        'job_card_number',
        'job_card_date',
        'target_date',
        'party_id',
        'item_id',
        'item_revision',
        'sales_order_line_id',
        'plan_id',
        'ordered_qty',
        'manufacturing_route',
        'current_process_id',
        'output_location_id',
        'status',
        'remark',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'job_card_date' => 'date',
        'target_date' => 'date',
        'party_id' => 'integer',
        'item_id' => 'integer',
        'sales_order_line_id' => 'integer',
        'plan_id' => 'integer',
        'ordered_qty' => 'decimal:3',
        'manufacturing_route' => 'integer',
        'current_process_id' => 'integer',
        'output_location_id' => 'integer',
        'status' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'party_id');
    }

    /** The sales order line this card produces for, if any. Kept visible after the line is deleted. */
    public function salesOrderLine(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class, 'sales_order_line_id')->withTrashed();
    }

    public function outputLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'output_location_id');
    }

    public function currentProcess(): BelongsTo
    {
        return $this->belongsTo(Process::class, 'current_process_id');
    }

    public function routes(): HasMany
    {
        return $this->hasMany(JobCardRoute::class);
    }
}
