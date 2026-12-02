<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rejection extends Model
{
    use SoftDeletes;

    protected $table = 'rejections';

    const STATUS_PENDING = 0;
    const STATUS_REVIEWED = 1;

    protected $fillable = [
        'job_card_id',
        'process_id',
        'process_log_id',
        'rejected_qty',
        'reason_code',
        'review_status',
    ];

    protected $casts = [
        'job_card_id' => 'integer',
        'process_id' => 'integer',
        'process_log_id' => 'integer',
        'rejected_qty' => 'decimal:3',
        'review_status' => 'integer',
    ];

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function processLog(): BelongsTo
    {
        return $this->belongsTo(ProcessLog::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(RejectionReview::class);
    }
}
