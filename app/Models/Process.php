<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Process extends Model
{
    use SoftDeletes;

    protected $table = 'processes';

    protected $fillable = [
        'process_name',
        'process_code',
        'cycle_time',
        'inspection_required',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'cycle_time' => 'integer',
        'inspection_required' => 'boolean',
        'status' => 'integer',
    ];
}
