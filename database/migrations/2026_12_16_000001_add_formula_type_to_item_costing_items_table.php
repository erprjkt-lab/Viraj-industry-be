<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_costing_items', function (Blueprint $table) {
            $table->string('formula_type', 20)->default('standard')->after('material_name');
            $table->decimal('rate2', 15, 3)->default(0)->after('rate');
        });
    }

    public function down(): void
    {
        Schema::table('item_costing_items', function (Blueprint $table) {
            $table->dropColumn(['formula_type', 'rate2']);
        });
    }
};
