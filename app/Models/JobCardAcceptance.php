<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobCardAcceptance extends Model
{
    use SoftDeletes;

    protected $table = 'job_card_acceptances';

    protected $fillable = [
        'movement_id',
        'is_rework',
        'accepted_qty',
        'short_qty',
        'accepted_at',
        'accepted_by',
    ];

    protected $casts = [
        'movement_id' => 'integer',
        'is_rework' => 'boolean',
        'accepted_qty' => 'decimal:3',
        'short_qty' => 'decimal:3',
        'accepted_at' => 'datetime',
        'accepted_by' => 'integer',
    ];

    public function movement(): BelongsTo
    {
        return $this->belongsTo(JobCardMovement::class, 'movement_id');
    }

    public function acceptedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'accepted_by');
    }
}
