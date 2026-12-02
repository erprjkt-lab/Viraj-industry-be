<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_issues', function (Blueprint $table) {
            $table->unsignedBigInteger('item_id')->nullable()->after('stock_requisition_item_id');
            $table->unsignedBigInteger('issued_to')->nullable()->after('issued_by');

            $table->index('item_id');
        });

        // stock_requisition_item_id must allow NULL for direct (no-requisition) issues.
        // Raw SQL avoids a doctrine/dbal dependency just for Blueprint::change().
        DB::statement('ALTER TABLE stock_issues MODIFY stock_requisition_item_id BIGINT UNSIGNED NULL');

        Schema::table('stock_issues', function (Blueprint $table) {
            $table->foreign('issued_to')->references('id')->on('employees')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('stock_issues', function (Blueprint $table) {
            $table->dropForeign(['issued_to']);
            $table->dropIndex(['item_id']);
            $table->dropColumn(['item_id', 'issued_to']);
        });

        DB::statement('ALTER TABLE stock_issues MODIFY stock_requisition_item_id BIGINT UNSIGNED NOT NULL');
    }
};
