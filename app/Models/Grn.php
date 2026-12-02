<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Grn extends Model
{
    use SoftDeletes;

    protected $table = 'grn';

    const STATUS_RECEIVED = 1;
    const STATUS_QC_PENDING = 2;
    const STATUS_COMPLETED = 3;
    const STATUS_CANCELLED = 4;

    protected $fillable = [
        'grn_no',
        'supplier_id',
        'supplier_doc_no',
        'supplier_doc_date',
        'grn_date',
        'status',
        'remark',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'supplier_id' => 'integer',
        'supplier_doc_date' => 'date',
        'grn_date' => 'date',
        'status' => 'integer',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GrnItem::class);
    }
}
