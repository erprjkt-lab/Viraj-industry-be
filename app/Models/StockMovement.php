<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    const UPDATED_AT = null;

    protected $table = 'stock_movement';

    const TYPE_GRN_RECEIPT = 1;
    const TYPE_QC_ACCEPT = 2;
    const TYPE_QC_REJECT = 3;
    const TYPE_REVERSAL = 4;
    const TYPE_SALES_ISSUE = 5;
    const TYPE_PRODUCTION_ISSUE = 6;
    const TYPE_PRODUCTION_RECEIPT = 7;
    const TYPE_PACKING_ISSUE = 8;
    const TYPE_STOCK_TRANSFER = 9;
    const TYPE_PURCHASE_RETURN = 10;
    const TYPE_PRODUCTION_RETURN = 11;
    const TYPE_GENERAL_ISSUE = 12;
    const TYPE_ADJUSTMENT_IN = 13;
    const TYPE_ADJUSTMENT_OUT = 14;
    const TYPE_DIRECT_ISSUE = 15;
    const TYPE_CUSTOMER_RETURN = 16;
    const TYPE_OPENING_STOCK = 17;

    const TYPE_LABELS = [
        self::TYPE_GRN_RECEIPT => 'GRN Receipt',
        self::TYPE_QC_ACCEPT => 'QC Accept',
        self::TYPE_QC_REJECT => 'QC Reject',
        self::TYPE_REVERSAL => 'Reversal',
        self::TYPE_SALES_ISSUE => 'Sales Issue',
        self::TYPE_PRODUCTION_ISSUE => 'Production Issue',
        self::TYPE_PRODUCTION_RECEIPT => 'Production Receipt',
        self::TYPE_PACKING_ISSUE => 'Packing Issue',
        self::TYPE_STOCK_TRANSFER => 'Stock Transfer',
        self::TYPE_PURCHASE_RETURN => 'Purchase Return',
        self::TYPE_PRODUCTION_RETURN => 'Production Return',
        self::TYPE_GENERAL_ISSUE => 'General Issue',
        self::TYPE_ADJUSTMENT_IN => 'Adjustment In',
        self::TYPE_ADJUSTMENT_OUT => 'Adjustment Out',
        self::TYPE_DIRECT_ISSUE => 'Direct Issue',
        self::TYPE_CUSTOMER_RETURN => 'Customer Return',
        self::TYPE_OPENING_STOCK => 'Opening Stock',
    ];

    const IN = 1;
    const OUT = 2;

    protected $fillable = [
        'item_id',
        'location_id',
        'batch_no',
        'heat_no',
        'serial_no',
        'transaction_type',
        'trans_id',
        'trans_item_id',
        'transaction_date',
        'quantity',
        'in_out',
        'rate',
        'reference_movement_id',
        'created_by',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'location_id' => 'integer',
        'transaction_type' => 'integer',
        'trans_id' => 'integer',
        'trans_item_id' => 'integer',
        'transaction_date' => 'datetime',
        'quantity' => 'decimal:3',
        'in_out' => 'integer',
        'rate' => 'decimal:2',
        'reference_movement_id' => 'integer',
        'created_by' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function referenceMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'reference_movement_id');
    }
}
