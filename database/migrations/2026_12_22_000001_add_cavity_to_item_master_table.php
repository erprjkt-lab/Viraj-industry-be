<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Finished goods only; null when not given.
        Schema::table('item_master', function (Blueprint $table) {
            $table->unsignedInteger('cavity')->nullable()->after('weight');
        });
    }

    public function down(): void
    {
        Schema::table('item_master', function (Blueprint $table) {
            $table->dropColumn('cavity');
        });
    }
};
