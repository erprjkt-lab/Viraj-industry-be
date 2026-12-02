<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use SoftDeletes;

    protected $table = 'attendances';

    const STATUS_PRESENT = 1;
    const STATUS_ABSENT = 2;
    const STATUS_HALF_DAY = 3;
    const STATUS_LEAVE = 4;

    const STATUS_CODES = [
        self::STATUS_PRESENT => 'P',
        self::STATUS_ABSENT => 'A',
        self::STATUS_HALF_DAY => 'HD',
        self::STATUS_LEAVE => 'L',
    ];

    const STATUS_LABELS = [
        self::STATUS_PRESENT => 'Present',
        self::STATUS_ABSENT => 'Absent',
        self::STATUS_HALF_DAY => 'Half Day',
        self::STATUS_LEAVE => 'Leave',
    ];

    protected $fillable = [
        'employee_id',
        'attendance_date',
        'status',
        'check_in_time',
        'check_out_time',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'employee_id' => 'integer',
        'attendance_date' => 'date',
        'status' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
