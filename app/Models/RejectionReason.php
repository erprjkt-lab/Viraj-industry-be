<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RejectionReason extends Model
{
    use SoftDeletes;

    protected $table = 'rejection_reasons';

    const TYPE_REJECT = 1;
    const TYPE_REWORK = 2;

    protected $fillable = [
        'type',
        'reason',
        'code',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'type' => 'integer',
        'status' => 'integer',
    ];
}
