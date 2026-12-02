<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InspectionReport extends Model
{
    use SoftDeletes;

    protected $table = 'inspection_reports';

    const STATUS_SUBMITTED = 1;
    const STATUS_APPROVED = 2;

    const REPORT_TYPE_IN_PROCESS = 1;
    const REPORT_TYPE_FINAL = 2;
    const REPORT_TYPE_INCOMING = 3;

    const CONTROL_METHOD_BY_TYPE = [
        self::REPORT_TYPE_IN_PROCESS => 'IPR',
        self::REPORT_TYPE_FINAL => 'FIR',
        self::REPORT_TYPE_INCOMING => 'IIR',
    ];

    const REPORT_TYPE_LABELS = self::CONTROL_METHOD_BY_TYPE;

    // RBAC module key (config/rbac_modules.php) that gates each report_type —
    // IPR/FIR/IIR share one controller/table, so permission is checked per
    // report_type in the controller rather than via route-level middleware.
    const MODULE_KEY_BY_TYPE = [
        self::REPORT_TYPE_IN_PROCESS => 'ipr',
        self::REPORT_TYPE_FINAL => 'fir',
        self::REPORT_TYPE_INCOMING => 'iir',
    ];

    protected $fillable = [
        'report_type',
        'job_card_id',
        'grn_id',
        'grn_item_id',
        'item_id',
        'report_number',
        'report_date',
        'process_id',
        'item_revision',
        'sampling_qty',
        'ok_qty',
        'rejected_qty',
        'attachment_path',
        'approved_by',
        'approved_at',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'report_type' => 'integer',
        'job_card_id' => 'integer',
        'grn_id' => 'integer',
        'grn_item_id' => 'integer',
        'item_id' => 'integer',
        'report_date' => 'date',
        'process_id' => 'integer',
        'sampling_qty' => 'integer',
        'ok_qty' => 'decimal:3',
        'rejected_qty' => 'decimal:3',
        'approved_by' => 'integer',
        'approved_at' => 'datetime',
        'status' => 'integer',
    ];

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function grn(): BelongsTo
    {
        return $this->belongsTo(Grn::class);
    }

    public function grnItem(): BelongsTo
    {
        return $this->belongsTo(GrnItem::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function approvedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by');
    }

    public function readings(): HasMany
    {
        return $this->hasMany(InspectionReading::class);
    }
}
