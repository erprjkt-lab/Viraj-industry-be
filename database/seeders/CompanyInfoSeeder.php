<?php

namespace Database\Seeders;

use App\Models\CompanyInfo;
use Illuminate\Database\Seeder;

class CompanyInfoSeeder extends Seeder
{
    public function run(): void
    {
        CompanyInfo::firstOrCreate([], [
            'name' => 'Virat foundry & engineers',
            'address_line1' => 'PLOT NO. 2 & 3, MADHAV INDUSTRIAL PARK 1, SR. NO. 123,',
            'address_line2' => 'LODHIKA, BALSAR, GUJARAT',
            'state' => 'Gujarat',
            'gstin' => '24AAWFV3059J1ZJ',
            'phone' => '+91 9662800890',
        ]);
    }
}
