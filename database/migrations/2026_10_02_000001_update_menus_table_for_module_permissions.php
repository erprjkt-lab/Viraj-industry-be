<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->string('module_key')->nullable()->after('route');
            $table->json('actions')->nullable()->after('module_key');
            $table->dropColumn('permission_name');

            $table->unique('module_key');
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropUnique(['module_key']);
            $table->dropColumn(['module_key', 'actions']);
            $table->string('permission_name')->nullable()->after('route');
        });
    }
};
