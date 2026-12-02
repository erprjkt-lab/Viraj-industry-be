<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabourCost extends Model
{
    use SoftDeletes;

    protected $table = 'labour_costs';

    protected $fillable = [
        'entry_date',
        'month',
        'year',
        'total_casting',
        'total_salary',
        'cost_per_kg',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'year' => 'integer',
        'total_casting' => 'decimal:2',
        'total_salary' => 'decimal:2',
        'cost_per_kg' => 'decimal:6',
    ];
}
