<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemProcessRoute extends Model
{
    use SoftDeletes;

    protected $table = 'item_process_routes';

    protected $fillable = [
        'item_id',
        'process_id',
        'sequence_no',
        'cycle_time_seconds',
        'cavity',
        'is_optional',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'process_id' => 'integer',
        'sequence_no' => 'integer',
        'cycle_time_seconds' => 'integer',
        'cavity' => 'integer',
        'is_optional' => 'boolean',
        'status' => 'integer',
    ];

    public function item()
    {
        return $this->belongsTo(ItemMaster::class, 'item_id');
    }

    public function process()
    {
        return $this->belongsTo(Process::class);
    }
}
