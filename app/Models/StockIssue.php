<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockIssue extends Model
{
    use SoftDeletes;

    protected $table = 'stock_issues';

    protected $fillable = [
        'stock_requisition_item_id',
        'item_id',
        'store_location_id',
        'batch_no',
        'heat_no',
        'issued_qty',
        'issue_date',
        'issued_by',
        'issued_to',
        'stock_movement_id',
    ];

    protected $casts = [
        'stock_requisition_item_id' => 'integer',
        'item_id' => 'integer',
        'store_location_id' => 'integer',
        'issued_qty' => 'decimal:3',
        'issue_date' => 'date',
        'issued_by' => 'integer',
        'issued_to' => 'integer',
        'stock_movement_id' => 'integer',
    ];

    public function requisitionItem(): BelongsTo
    {
        return $this->belongsTo(StockRequisitionItem::class, 'stock_requisition_item_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function storeLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'store_location_id');
    }

    public function issuedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'issued_by');
    }

    public function issuedToEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'issued_to');
    }
}
