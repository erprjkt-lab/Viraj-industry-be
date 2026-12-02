<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaterialGrade extends Model
{
    use SoftDeletes;

    protected $table = 'material_grades';

    protected $fillable = [
        'material_grade',
        'material_type',
        'standard',
        'specification',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => 'integer',
    ];
}
