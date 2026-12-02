<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DieBlock extends Model
{
    use SoftDeletes;

    protected $table = 'dies_blocks';

    protected $fillable = [
        'code',
        'name',
        'type',
        'description',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => 'integer',
    ];
}
