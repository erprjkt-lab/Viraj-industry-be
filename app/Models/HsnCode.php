<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HsnCode extends Model
{
    use SoftDeletes;

    protected $table = 'hsn_codes';

    protected $fillable = [
        'hsn',
        'description',
        'gst_rate',
        'cgst_rate',
        'sgst_rate',
        'igst_rate',
        'cess_rate',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'gst_rate' => 'decimal:2',
        'cgst_rate' => 'decimal:2',
        'sgst_rate' => 'decimal:2',
        'igst_rate' => 'decimal:2',
        'cess_rate' => 'decimal:2',
        'status' => 'integer',
    ];
}
