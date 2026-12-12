<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('furnace_log_items', function (Blueprint $table) {
            $table->decimal('melting_ms_kg', 10, 3)->nullable()->after('melting_foundry_return_pct');
        });
    }

    public function down(): void
    {
        Schema::table('furnace_log_items', function (Blueprint $table) {
            $table->dropColumn('melting_ms_kg');
        });
    }
};
