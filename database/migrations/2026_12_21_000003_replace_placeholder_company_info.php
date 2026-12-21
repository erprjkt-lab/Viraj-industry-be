<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A database seeded before the company details were filled in still carries
 * the "CoreFlow Tech" placeholder row, which then prints on every bill. Swap
 * it for Virat's details. A row someone already edited is left alone.
 */
return new class extends Migration
{
    private const PLACEHOLDER_NAME = 'CoreFlow Tech';

    public function up(): void
    {
        DB::table('company_info')
            ->where('name', self::PLACEHOLDER_NAME)
            ->update([
                'name' => 'Virat foundry & engineers',
                'address_line1' => 'PLOT NO. 2 & 3, MADHAV INDUSTRIAL PARK 1, SR. NO. 123,',
                'address_line2' => 'LODHIKA, BALSAR, GUJARAT',
                'city' => null,
                'state' => 'Gujarat',
                'pincode' => null,
                'gstin' => '24AAWFV3059J1ZJ',
                'pan' => null,
                'phone' => '+91 9662800890',
                'email' => null,
                'website' => null,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Data fix: the placeholder is not worth restoring.
    }
};
