<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InspectionParameter extends Model
{
    use SoftDeletes;

    protected $table = 'inspection_parameters';

    const TYPE_PRODUCT = 1;
    const TYPE_PROCESS = 2;

    protected $fillable = [
        'item_id',
        'process_id',
        'param_type',
        'parameter',
        'specification',
        'min',
        'max',
        'machine_tool',
        'instrument',
        'char_class',
        'size',
        'frequency',
        'freq_unit',
        'reaction_plan',
        'control_method',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'process_id' => 'integer',
        'param_type' => 'integer',
        'min' => 'decimal:4',
        'max' => 'decimal:4',
        'frequency' => 'decimal:2',
        'status' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }
}
