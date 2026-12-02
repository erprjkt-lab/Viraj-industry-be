<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_master', function (Blueprint $table) {
            $table->boolean('batch_tracking')->default(false)->after('status');
            $table->boolean('heat_tracking')->default(false)->after('batch_tracking');
            $table->boolean('serial_tracking')->default(false)->after('heat_tracking');
        });
    }

    public function down(): void
    {
        Schema::table('item_master', function (Blueprint $table) {
            $table->dropColumn(['batch_tracking', 'heat_tracking', 'serial_tracking']);
        });
    }
};
