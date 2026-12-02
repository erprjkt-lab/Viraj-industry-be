<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceChecklistItem extends Model
{
    use SoftDeletes;

    protected $table = 'maintenance_checklist_items';

    const UNIT_DAYS = 'days';
    const UNIT_WEEKS = 'weeks';
    const UNIT_MONTHS = 'months';
    const UNIT_RUN_HOURS = 'run_hours';

    protected $fillable = [
        'schedule_id',
        'item_text',
        'frequency_value',
        'frequency_unit',
        'last_done_at',
        'next_due_at',
        'sequence_no',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'schedule_id' => 'integer',
        'frequency_value' => 'integer',
        'sequence_no' => 'integer',
        'last_done_at' => 'date',
        'next_due_at' => 'date',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(MaintenanceSchedule::class, 'schedule_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class, 'checklist_item_id');
    }

    public function isDue(): bool
    {
        return $this->next_due_at !== null && $this->next_due_at->lte(now()->startOfDay());
    }
}
