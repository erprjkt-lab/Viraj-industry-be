<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaterialIssue extends Model
{
    use SoftDeletes;

    protected $table = 'material_issues';

    protected $fillable = [
        'job_card_bom_requirement_id',
        'store_location_id',
        'batch_no',
        'heat_no',
        'serial_no',
        'issued_qty',
        'issue_date',
        'issued_by',
        'stock_movement_id',
    ];

    protected $casts = [
        'job_card_bom_requirement_id' => 'integer',
        'store_location_id' => 'integer',
        'issued_qty' => 'decimal:3',
        'issue_date' => 'date',
        'issued_by' => 'integer',
        'stock_movement_id' => 'integer',
    ];

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(JobCardBomRequirement::class, 'job_card_bom_requirement_id');
    }

    public function storeLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'store_location_id');
    }

    public function issuedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'issued_by');
    }
}
