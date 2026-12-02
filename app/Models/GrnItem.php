<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GrnItem extends Model
{
    use SoftDeletes;

    protected $table = 'grn_items';

    const LINE_STATUS_RECEIVED_BLOCKED = 0;
    const LINE_STATUS_QC_PENDING = 1;
    const LINE_STATUS_QC_DONE = 2;
    const LINE_STATUS_STOCK_POSTED = 3;
    const LINE_STATUS_CANCELLED = 4;

    protected $fillable = [
        'grn_id',
        'po_item_id',
        'item_id',
        'grade_id',
        'received_qty',
        'commercial_unit',
        'commercial_qty',
        'rate',
        'batch_no',
        'heat_no',
        'heat_verified',
        'serial_no',
        'location_id',
        'accepted_qty',
        'rejected_qty',
        'short_qty',
        'billed_qty',
        'inspected_by',
        'inspected_at',
        'test_report_id',
        'stock_movement_id',
        'line_status',
        'remark',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'grn_id' => 'integer',
        'po_item_id' => 'integer',
        'item_id' => 'integer',
        'grade_id' => 'integer',
        'received_qty' => 'decimal:3',
        'commercial_qty' => 'decimal:3',
        'rate' => 'decimal:2',
        'heat_verified' => 'boolean',
        'location_id' => 'integer',
        'accepted_qty' => 'decimal:3',
        'rejected_qty' => 'decimal:3',
        'short_qty' => 'decimal:3',
        'billed_qty' => 'decimal:3',
        'inspected_by' => 'integer',
        'inspected_at' => 'datetime',
        'test_report_id' => 'integer',
        'stock_movement_id' => 'integer',
        'line_status' => 'integer',
    ];

    public function grn(): BelongsTo
    {
        return $this->belongsTo(Grn::class);
    }

    public function poItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'po_item_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(MaterialGrade::class, 'grade_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function approvedTestReport(): BelongsTo
    {
        return $this->belongsTo(GrnTestReport::class, 'test_report_id');
    }

    public function testReports(): HasMany
    {
        return $this->hasMany(GrnTestReport::class);
    }

    public function inspectionReports(): HasMany
    {
        return $this->hasMany(InspectionReport::class, 'grn_item_id');
    }

    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'stock_movement_id');
    }
}
