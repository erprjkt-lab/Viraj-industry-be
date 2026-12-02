<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movement', function (Blueprint $table) {
            $table->index('transaction_date');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->index('attendance_date');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movement', function (Blueprint $table) {
            $table->dropIndex(['transaction_date']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex(['attendance_date']);
        });
    }
};
