<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobCardMovement extends Model
{
    use SoftDeletes;

    protected $table = 'job_card_movements';

    protected $fillable = [
        'job_card_id',
        'from_process_id',
        'to_process_id',
        'rejection_review_id',
        'is_rework',
        'moved_qty',
        'moved_at',
        'moved_by',
        'stock_movement_id',
    ];

    protected $casts = [
        'job_card_id' => 'integer',
        'from_process_id' => 'integer',
        'to_process_id' => 'integer',
        'rejection_review_id' => 'integer',
        'is_rework' => 'boolean',
        'moved_qty' => 'decimal:3',
        'moved_at' => 'datetime',
        'moved_by' => 'integer',
        'stock_movement_id' => 'integer',
    ];

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function fromProcess(): BelongsTo
    {
        return $this->belongsTo(Process::class, 'from_process_id');
    }

    public function toProcess(): BelongsTo
    {
        return $this->belongsTo(Process::class, 'to_process_id');
    }

    public function movedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'moved_by');
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(JobCardAcceptance::class, 'movement_id');
    }

    public function rejectionReview(): BelongsTo
    {
        return $this->belongsTo(RejectionReview::class);
    }
}
