<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inspection_readings', function (Blueprint $table) {
            $table->dropColumn('sampling_qty');
        });
    }

    public function down(): void
    {
        Schema::table('inspection_readings', function (Blueprint $table) {
            $table->unsignedInteger('sampling_qty')->default(1)->after('inspected_by');
        });
    }
};
