<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Location extends Model
{
    use SoftDeletes;

    protected $table = 'location_master';

    protected $fillable = [
        'code',
        'name',
        'parent_location_id',
        'location_type',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'parent_location_id' => 'integer',
        'location_type' => 'integer',
        'is_active' => 'boolean',
    ];

    public function parent()
    {
        return $this->belongsTo(Location::class, 'parent_location_id');
    }

    public function children()
    {
        return $this->hasMany(Location::class, 'parent_location_id')->orderBy('name');
    }

    public function childrenRecursive()
    {
        return $this->children()->with('childrenRecursive');
    }
}
