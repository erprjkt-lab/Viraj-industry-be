<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shift extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'shifts';

    protected $fillable = [
        'shift_name',
        'shift_start',
        'shift_end',
        'lunch_start',
        'lunch_end',
        'created_by',
        'updated_by',
    ];
}
