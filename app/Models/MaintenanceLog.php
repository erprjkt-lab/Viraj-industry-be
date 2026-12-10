<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceLog extends Model
{
    use SoftDeletes;

    protected $table = 'maintenance_logs';

    const TYPE_PREVENTIVE = 1;
    const TYPE_BREAKDOWN = 2;

    const STATUS_OPEN = 0;
    const STATUS_IN_PROGRESS = 1;
    const STATUS_COMPLETED = 2;
    const STATUS_APPROVED = 3;

    protected $fillable = [
        'machine_id',
        'checklist_item_id',
        'type',
        'reported_at',
        'started_at',
        'completed_at',
        'downtime_minutes',
        'performed_by',
        'description',
        'measured_value',
        'heat_count',
        'cost',
        'status',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'machine_id' => 'integer',
        'checklist_item_id' => 'integer',
        'type' => 'integer',
        'reported_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'downtime_minutes' => 'integer',
        'heat_count' => 'integer',
        'performed_by' => 'integer',
        'cost' => 'decimal:2',
        'status' => 'integer',
        'approved_by' => 'integer',
        'approved_at' => 'datetime',
    ];

    public function machine(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'machine_id');
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(MaintenanceChecklistItem::class, 'checklist_item_id');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'performed_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by');
    }
}
