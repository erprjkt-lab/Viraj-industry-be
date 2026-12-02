<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerComplaint extends Model
{
    use SoftDeletes;

    protected $table = 'customer_complaints';

    const STATUS_OPEN = 0;
    const STATUS_IN_REVIEW = 1;
    const STATUS_RESOLVED = 2;
    const STATUS_CLOSED = 3;

    protected $fillable = [
        'complaint_number',
        'complaint_date',
        'party_id',
        'sales_invoice_id',
        'item_id',
        'defect_image',
        'complaint_description',
        'product_returned',
        'return_location_id',
        'batch_no',
        'returned_qty',
        'stock_movement_id',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'complaint_date' => 'date',
        'party_id' => 'integer',
        'sales_invoice_id' => 'integer',
        'item_id' => 'integer',
        'product_returned' => 'boolean',
        'return_location_id' => 'integer',
        'returned_qty' => 'decimal:3',
        'stock_movement_id' => 'integer',
        'status' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function party(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'party_id');
    }

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function returnLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'return_location_id');
    }

    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'stock_movement_id');
    }

    public function resolutions(): HasMany
    {
        return $this->hasMany(ComplaintResolution::class, 'customer_complaint_id');
    }
}
