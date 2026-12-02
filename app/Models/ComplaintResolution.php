<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ComplaintResolution extends Model
{
    use SoftDeletes;

    protected $table = 'complaint_resolutions';

    protected $fillable = [
        'customer_complaint_id',
        'report_number',
        'report_document',
        'action_taken',
        'customer_feedback_reference',
        'remark',
        'resolved_by',
        'resolved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'customer_complaint_id' => 'integer',
        'resolved_by' => 'integer',
        'resolved_at' => 'datetime',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(CustomerComplaint::class, 'customer_complaint_id');
    }

    public function resolvedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'resolved_by');
    }
}
