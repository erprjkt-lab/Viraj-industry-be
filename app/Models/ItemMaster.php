<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemMaster extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'item_master';

    const TYPE_FG = 1;
    const TYPE_RM = 2;
    const TYPE_CONSUMABLE = 3;
    const TYPE_MACHINE = 4;
    const TYPE_GAUGE_INSTRUMENT = 5;
    const TYPE_PACKING_MATERIAL = 6;

    const TYPES = [
        self::TYPE_FG => 'fg',
        self::TYPE_RM => 'rm',
        self::TYPE_CONSUMABLE => 'consumable',
        self::TYPE_MACHINE => 'machine',
        self::TYPE_GAUGE_INSTRUMENT => 'gauge_instrument',
        self::TYPE_PACKING_MATERIAL => 'packing_material',
    ];

    const CODE_PREFIXES = [
        self::TYPE_FG => 'FG',
        self::TYPE_RM => 'RM',
        self::TYPE_CONSUMABLE => 'CN',
        self::TYPE_MACHINE => 'MC',
        self::TYPE_GAUGE_INSTRUMENT => 'GI',
        self::TYPE_PACKING_MATERIAL => 'PM',
    ];

    protected $fillable = [
        'item_type',
        'item_code',
        'item_name',
        'category_id',
        'brand',
        'uom_id',
        'alternate_uom_id',
        'hsn_code',
        'gst_percent',
        'description',
        'image',
        'price',
        'reorder_level',
        'status',
        'batch_tracking',
        'heat_tracking',
        'serial_tracking',
        'party_id',
        'customer_part_no',
        'drawing_no',
        'drawing_revision',
        'drawing_file',
        'material_grade',
        'weight',
        'cavity',
        'material_type',
        'shape',
        'diameter',
        'width',
        'thickness',
        'length',
        'density',
        'color',
        'machine_make',
        'model',
        'serial_number',
        'capacity',
        'power_rating',
        'installation_date',
        'purchase_date',
        'warranty_expiry',
        'amc_expiry',
        'maintenance_interval',
        'machine_location',
        'gauge_type',
        'instrument_range',
        'accuracy',
        'least_count',
        'calibration_frequency',
        'calibration_due_date',
        'certificate_number',
        'manufacturer',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'item_type' => 'integer',
        'category_id' => 'integer',
        'uom_id' => 'integer',
        'alternate_uom_id' => 'integer',
        'party_id' => 'integer',
        'material_grade' => 'integer',
        'cavity' => 'integer',
        'gst_percent' => 'decimal:2',
        'price' => 'decimal:2',
        'reorder_level' => 'decimal:3',
        'weight' => 'decimal:3',
        'diameter' => 'decimal:3',
        'width' => 'decimal:3',
        'thickness' => 'decimal:3',
        'length' => 'decimal:3',
        'density' => 'decimal:3',
        'status' => 'integer',
        'batch_tracking' => 'boolean',
        'heat_tracking' => 'boolean',
        'serial_tracking' => 'boolean',
        'installation_date' => 'date',
        'purchase_date' => 'date',
        'warranty_expiry' => 'date',
        'amc_expiry' => 'date',
        'calibration_due_date' => 'date',
    ];

    public function itemType()
    {
        return $this->belongsTo(ItemType::class, 'item_type', 'id');
    }

    public function itemStocks()
    {
        return $this->hasMany(ItemStock::class, 'item_id');
    }

    public function party()
    {
        return $this->belongsTo(PartyMaster::class, 'party_id');
    }

    public function category()
    {
        return $this->belongsTo(ItemCategory::class, 'category_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function alternateUom()
    {
        return $this->belongsTo(Uom::class, 'alternate_uom_id');
    }

    public function materialGrade()
    {
        return $this->belongsTo(MaterialGrade::class, 'material_grade');
    }
}
