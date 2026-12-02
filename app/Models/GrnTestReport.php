<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GrnTestReport extends Model
{
    use SoftDeletes;

    protected $table = 'grn_test_report_v2';

    const STATUS_PENDING = 0;
    const STATUS_RECEIVED = 1;
    const STATUS_APPROVED = 2;

    protected $fillable = [
        'grn_item_id',
        'batch_no',
        'heat_no',
        'testing_agency',
        'test_type',
        'sample_qty',
        'test_report_no',
        'test_result',
        'inspector_name',
        'certificate_file',
        'approved_by',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'grn_item_id' => 'integer',
        'sample_qty' => 'decimal:2',
        'approved_by' => 'integer',
        'status' => 'integer',
    ];

    public function grnItem(): BelongsTo
    {
        return $this->belongsTo(GrnItem::class);
    }
}
