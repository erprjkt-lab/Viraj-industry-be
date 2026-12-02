<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MachinePlan extends Model
{
    use SoftDeletes;

    protected $table = 'machine_plans';

    const STATUS_QUEUED = 0;
    const STATUS_RUNNING = 1;
    const STATUS_DONE = 2;

    protected $fillable = [
        'machine_id',
        'job_card_id',
        'process_id',
        'sequence_no',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'machine_id' => 'integer',
        'job_card_id' => 'integer',
        'process_id' => 'integer',
        'sequence_no' => 'integer',
        'status' => 'integer',
    ];

    public function machine(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'machine_id');
    }

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }
}
