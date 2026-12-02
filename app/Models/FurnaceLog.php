<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FurnaceLog extends Model
{
    use SoftDeletes;

    protected $table = 'furnace_logs';

    protected $fillable = [
        'log_date',
        'supervisor_id',
        'furnace_id',
        'grade_id',
        'prepared_by',
        'reviewed_by',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'log_date' => 'date',
        'supervisor_id' => 'integer',
        'furnace_id' => 'integer',
        'grade_id' => 'integer',
        'prepared_by' => 'integer',
        'reviewed_by' => 'integer',
    ];

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }

    public function furnace(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'furnace_id');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(MaterialGrade::class, 'grade_id');
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'prepared_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reviewed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(FurnaceLogItem::class, 'furnace_log_id');
    }
}
