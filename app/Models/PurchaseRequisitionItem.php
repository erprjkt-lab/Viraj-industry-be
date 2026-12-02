<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseRequisitionItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'purchase_requisition_items';

    protected $fillable = [
        'purchase_requisition_id',
        'item_id',
        'item_description',
        'required_qty',
        'uom_id',
        'required_date',
        'pending_qty',
        'remarks',
    ];

    protected $casts = [
        'purchase_requisition_id' => 'integer',
        'item_id' => 'integer',
        'required_qty' => 'decimal:4',
        'uom_id' => 'integer',
        'required_date' => 'date',
        'pending_qty' => 'decimal:4',
    ];

    public function purchaseRequisition(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function purchaseEnquiryItems(): HasMany
    {
        return $this->hasMany(PurchaseEnquiryItem::class);
    }
}
