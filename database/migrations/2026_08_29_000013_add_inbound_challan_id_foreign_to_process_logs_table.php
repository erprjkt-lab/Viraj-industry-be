<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_logs', function (Blueprint $table) {
            $table->foreign('inbound_challan_id')->references('id')->on('job_card_challans')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('process_logs', function (Blueprint $table) {
            $table->dropForeign(['inbound_challan_id']);
        });
    }
};
