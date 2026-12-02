<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobCardBomRequirement extends Model
{
    use SoftDeletes;

    protected $table = 'job_card_bom_requirements';

    protected $fillable = [
        'job_card_id',
        'process_id',
        'component_item_id',
        'required_qty',
        'issued_qty',
        'returned_qty',
    ];

    protected $casts = [
        'job_card_id' => 'integer',
        'process_id' => 'integer',
        'component_item_id' => 'integer',
        'required_qty' => 'decimal:3',
        'issued_qty' => 'decimal:3',
        'returned_qty' => 'decimal:3',
    ];

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(ItemMaster::class, 'component_item_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(MaterialIssue::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(MaterialReturn::class);
    }
}
