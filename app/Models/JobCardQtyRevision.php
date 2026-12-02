<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobCardQtyRevision extends Model
{
    use SoftDeletes;

    protected $table = 'job_card_qty_revisions';

    protected $fillable = [
        'job_card_id',
        'old_qty',
        'new_qty',
        'reason',
        'revised_by',
        'revised_at',
    ];

    protected $casts = [
        'job_card_id' => 'integer',
        'old_qty' => 'decimal:3',
        'new_qty' => 'decimal:3',
        'revised_by' => 'integer',
        'revised_at' => 'datetime',
    ];

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function revisedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'revised_by');
    }
}
