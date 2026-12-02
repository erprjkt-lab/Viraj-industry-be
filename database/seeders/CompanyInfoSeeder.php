<?php

namespace Database\Seeders;

use App\Models\CompanyInfo;
use Illuminate\Database\Seeder;

class CompanyInfoSeeder extends Seeder
{
    public function run(): void
    {
        CompanyInfo::firstOrCreate([], [
            'name' => 'CoreFlow Tech',
            'address_line1' => '123 Industrial Estate',
            'address_line2' => 'Ahmedabad, Gujarat - 380001',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380001',
            'gstin' => '24AAAAA0000A1Z5',
            'pan' => 'AAAAA0000A',
            'phone' => '+91 90000 00000',
            'email' => 'info@coreflowtech.test',
            'website' => 'www.coreflowtech.test',
        ]);
    }
}
