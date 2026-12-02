<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Nnjeim\World\Models\Country;
use Nnjeim\World\Models\State;

class PartyMaster extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'party_master';

    protected $fillable = [
        'party_code',
        'party_name',
        'business_type',
        'role',
        'contact_person',
        'mobile',
        'email',
        'website',
        'address',
        'country_id',
        'state_id',
        'city',
        'pincode',
        'gst_number',
        'gst_type',
        'pan_number',
        'tan_number',
        'aadhaar_number',
        'credit_limit',
        'credit_days',
        'opening_balance',
        'balance_type',
        'payment_terms',
        'bank_name',
        'branch_name',
        'account_holder_name',
        'account_number',
        'ifsc_code',
        'upi_id',
        'service_category',
        'remarks',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'opening_balance' => 'decimal:2',
        'country_id' => 'integer',
        'state_id' => 'integer',
        'credit_days' => 'integer',
        'status' => 'integer',
        'role' => 'string',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_id');
    }
}
