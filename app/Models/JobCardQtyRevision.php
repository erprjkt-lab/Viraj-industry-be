<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobCardQtyRevision extends Model
{
    use SoftDeletes;

    protected $table = 'job_card_qty_revisions';

    protected $fillable = [
        'job_card_id',
        'old_qty',
        'new_qty',
        'sales_order_changed',
        'old_sales_order_line_id',
        'new_sales_order_line_id',
        'old_party_id',
        'new_party_id',
        'reason',
        'revised_by',
        'revised_at',
    ];

    protected $casts = [
        'job_card_id' => 'integer',
        'old_qty' => 'decimal:3',
        'new_qty' => 'decimal:3',
        'sales_order_changed' => 'boolean',
        'old_sales_order_line_id' => 'integer',
        'new_sales_order_line_id' => 'integer',
        'old_party_id' => 'integer',
        'new_party_id' => 'integer',
        'revised_by' => 'integer',
        'revised_at' => 'datetime',
    ];

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function oldSalesOrderLine(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class, 'old_sales_order_line_id')->withTrashed();
    }

    public function newSalesOrderLine(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class, 'new_sales_order_line_id')->withTrashed();
    }

    public function revisedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'revised_by');
    }
}
