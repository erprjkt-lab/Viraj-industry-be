<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('inbound_rework_review_id')->nullable()->after('inbound_challan_item_id');
            $table->foreign('inbound_rework_review_id')->references('id')->on('rejection_reviews')->onDelete('restrict');
            $table->index('inbound_rework_review_id');
        });
    }

    public function down(): void
    {
        Schema::table('process_logs', function (Blueprint $table) {
            $table->dropForeign(['inbound_rework_review_id']);
            $table->dropColumn('inbound_rework_review_id');
        });
    }
};
