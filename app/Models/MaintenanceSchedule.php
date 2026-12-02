<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceSchedule extends Model
{
    use SoftDeletes;

    protected $table = 'maintenance_schedules';

    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE = 1;

    protected $fillable = [
        'machine_id',
        'title',
        'assigned_to',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'machine_id' => 'integer',
        'assigned_to' => 'integer',
        'status' => 'integer',
    ];

    public function machine(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'machine_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_to');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MaintenanceChecklistItem::class, 'schedule_id');
    }
}
