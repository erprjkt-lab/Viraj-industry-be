<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_card_challan_items', function (Blueprint $table) {
            $table->decimal('weight', 18, 3)->nullable()->after('received_qty');
        });
    }

    public function down(): void
    {
        Schema::table('job_card_challan_items', function (Blueprint $table) {
            $table->dropColumn('weight');
        });
    }
};
