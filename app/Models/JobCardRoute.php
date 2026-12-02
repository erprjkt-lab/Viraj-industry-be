<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobCardRoute extends Model
{
    use SoftDeletes;

    protected $table = 'job_card_routes';

    protected $fillable = [
        'job_card_id',
        'process_id',
        'sequence_no',
    ];

    protected $casts = [
        'job_card_id' => 'integer',
        'process_id' => 'integer',
        'sequence_no' => 'integer',
    ];

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }
}
