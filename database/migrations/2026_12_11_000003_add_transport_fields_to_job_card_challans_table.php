<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_card_challans', function (Blueprint $table) {
            $table->string('vehicle_no', 20)->nullable()->after('destination_party_id');
            $table->string('transport_mode', 50)->nullable()->after('vehicle_no');
        });
    }

    public function down(): void
    {
        Schema::table('job_card_challans', function (Blueprint $table) {
            $table->dropColumn(['vehicle_no', 'transport_mode']);
        });
    }
};
