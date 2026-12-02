<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseEnquiryItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'purchase_enquiry_items';

    protected $fillable = [
        'purchase_enquiry_id',
        'purchase_requisition_item_id',
        'item_id',
        'item_description',
        'required_qty',
        'uom_id',
        'required_date',
        'preferred_delivery_date',
        'remarks',
    ];

    protected $casts = [
        'purchase_enquiry_id' => 'integer',
        'purchase_requisition_item_id' => 'integer',
        'item_id' => 'integer',
        'required_qty' => 'decimal:4',
        'uom_id' => 'integer',
        'required_date' => 'date',
        'preferred_delivery_date' => 'date',
    ];

    public function purchaseEnquiry(): BelongsTo
    {
        return $this->belongsTo(PurchaseEnquiry::class);
    }

    public function purchaseRequisitionItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisitionItem::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }
}
