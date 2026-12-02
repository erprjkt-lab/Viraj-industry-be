<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_adjustment_items', function (Blueprint $table) {
            $table->string('serial_no', 100)->default('NA')->after('heat_no');
        });

        Schema::table('material_issues', function (Blueprint $table) {
            $table->string('serial_no', 50)->nullable()->after('heat_no');
        });
    }

    public function down(): void
    {
        Schema::table('stock_adjustment_items', function (Blueprint $table) {
            $table->dropColumn('serial_no');
        });

        Schema::table('material_issues', function (Blueprint $table) {
            $table->dropColumn('serial_no');
        });
    }
};
