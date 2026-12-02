<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_logs', function (Blueprint $table) {
            $table->dropForeign(['inbound_challan_id']);
            $table->dropColumn('inbound_challan_id');
        });

        Schema::table('process_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('inbound_challan_item_id')->nullable()->after('bypassed_qty');
            $table->foreign('inbound_challan_item_id')->references('id')->on('job_card_challan_items')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('process_logs', function (Blueprint $table) {
            $table->dropForeign(['inbound_challan_item_id']);
            $table->dropColumn('inbound_challan_item_id');
        });

        Schema::table('process_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('inbound_challan_id')->nullable()->after('bypassed_qty');
            $table->foreign('inbound_challan_id')->references('id')->on('job_card_challans')->onDelete('restrict');
        });
    }
};
