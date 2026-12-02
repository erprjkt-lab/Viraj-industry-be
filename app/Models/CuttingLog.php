<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CuttingLog extends Model
{
    use SoftDeletes;

    protected $table = 'cutting_logs';

    protected $fillable = [
        'cutting_job_id',
        'log_date',
        'qty_cut',
        'operator_id',
    ];

    protected $casts = [
        'cutting_job_id' => 'integer',
        'log_date' => 'date',
        'qty_cut' => 'decimal:3',
        'operator_id' => 'integer',
    ];

    public function cuttingJob(): BelongsTo
    {
        return $this->belongsTo(CuttingJob::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'operator_id');
    }
}
