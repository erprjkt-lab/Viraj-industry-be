<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_master', function (Blueprint $table) {
            $table->decimal('reorder_level', 18, 3)->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('item_master', function (Blueprint $table) {
            $table->dropColumn('reorder_level');
        });
    }
};
