<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('operator_id')->nullable()->change();
            $table->unsignedBigInteger('shift_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('process_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('operator_id')->nullable(false)->change();
            $table->unsignedBigInteger('shift_id')->nullable(false)->change();
        });
    }
};
