<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InspectionReading extends Model
{
    use SoftDeletes;

    protected $table = 'inspection_readings';

    const RESULT_PASS = 1;
    const RESULT_FAIL = 2;

    protected $fillable = [
        'inspection_report_id',
        'parameter_id',
        'reading_date',
        'inspected_by',
        'measured_value',
        'tolerance_min',
        'tolerance_max',
        'result',
    ];

    protected $casts = [
        'inspection_report_id' => 'integer',
        'parameter_id' => 'integer',
        'reading_date' => 'date',
        'inspected_by' => 'integer',
        'measured_value' => 'decimal:4',
        'tolerance_min' => 'decimal:4',
        'tolerance_max' => 'decimal:4',
        'result' => 'integer',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(InspectionReport::class, 'inspection_report_id');
    }

    public function parameter(): BelongsTo
    {
        return $this->belongsTo(InspectionParameter::class, 'parameter_id');
    }

    public function inspectedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'inspected_by');
    }
}
