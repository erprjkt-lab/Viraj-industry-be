<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->string('vehicle_no', 20)->nullable()->after('gst_type');
            $table->string('transport_mode', 50)->nullable()->after('vehicle_no');
            $table->string('eway_bill_no', 30)->nullable()->after('transport_mode');
            $table->decimal('round_off', 10, 4)->default(0)->after('tax_amount');
        });
    }

    public function down(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropColumn(['vehicle_no', 'transport_mode', 'eway_bill_no', 'round_off']);
        });
    }
};
