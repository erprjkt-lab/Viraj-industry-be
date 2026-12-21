<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_process_routes', function (Blueprint $table) {
            $table->unsignedInteger('cavity')->default(1)->after('cycle_time_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('item_process_routes', function (Blueprint $table) {
            $table->dropColumn('cavity');
        });
    }
};
