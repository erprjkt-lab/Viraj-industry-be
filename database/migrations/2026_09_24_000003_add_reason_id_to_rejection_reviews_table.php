<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rejection_reviews', function (Blueprint $table) {
            $table->unsignedBigInteger('reason_id')->nullable()->after('decision');
            $table->foreign('reason_id')->references('id')->on('rejection_reasons')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('rejection_reviews', function (Blueprint $table) {
            $table->dropForeign(['reason_id']);
            $table->dropColumn('reason_id');
        });
    }
};
