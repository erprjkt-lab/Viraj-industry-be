<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyInfo extends Model
{
    protected $table = 'company_info';

    protected $fillable = [
        'name',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'pincode',
        'gstin',
        'pan',
        'phone',
        'email',
        'website',
        'bank_name',
        'bank_account_no',
        'bank_ifsc',
        'logo_path',
        'footer_image_path',
        'updated_by',
    ];

    // Single settings row — every print/header fetches this instead of
    // keeping its own query, and it self-heals to defaults if the row
    // was never created (e.g. fresh install before the seeder runs).
    public static function current(): self
    {
        return static::first() ?? new static([
            'name' => 'Your Company Name Pvt. Ltd.',
        ]);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? asset('storage/' . $this->logo_path) : null;
    }

    public function footerImageUrl(): ?string
    {
        return $this->footer_image_path ? asset('storage/' . $this->footer_image_path) : null;
    }
}
