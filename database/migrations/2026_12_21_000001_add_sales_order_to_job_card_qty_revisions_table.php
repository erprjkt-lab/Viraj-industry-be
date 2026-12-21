<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A job card revision can now also move the card to another sales order line
 * (or add / remove the link). The before/after line and customer are kept so
 * undoing the revision restores them. sales_order_changed tells a revision
 * that touched the link apart from older, qty-only rows whose columns are null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_card_qty_revisions', function (Blueprint $table) {
            $table->boolean('sales_order_changed')->default(false)->after('new_qty');
            $table->unsignedBigInteger('old_sales_order_line_id')->nullable()->after('sales_order_changed');
            $table->unsignedBigInteger('new_sales_order_line_id')->nullable()->after('old_sales_order_line_id');
            $table->unsignedBigInteger('old_party_id')->nullable()->after('new_sales_order_line_id');
            $table->unsignedBigInteger('new_party_id')->nullable()->after('old_party_id');
        });
    }

    public function down(): void
    {
        Schema::table('job_card_qty_revisions', function (Blueprint $table) {
            $table->dropColumn([
                'sales_order_changed',
                'old_sales_order_line_id',
                'new_sales_order_line_id',
                'old_party_id',
                'new_party_id',
            ]);
        });
    }
};
