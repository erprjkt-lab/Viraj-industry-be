<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_logs', function (Blueprint $table) {
            // Furnace heats run since the machine's previous finished maintenance,
            // frozen when this log is created.
            $table->unsignedInteger('heat_count')->nullable()->after('measured_value');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_logs', function (Blueprint $table) {
            $table->dropColumn('heat_count');
        });
    }
};
