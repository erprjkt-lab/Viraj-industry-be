<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_card_challans', function (Blueprint $table) {
            $table->dropForeign(['job_card_id']);
        });

        Schema::table('job_card_challans', function (Blueprint $table) {
            $table->dropIndex(['job_card_id', 'status']);
        });

        Schema::table('job_card_challans', function (Blueprint $table) {
            $table->dropColumn(['job_card_id', 'qty']);
        });
    }

    public function down(): void
    {
        Schema::table('job_card_challans', function (Blueprint $table) {
            $table->unsignedBigInteger('job_card_id')->nullable()->after('id');
            $table->decimal('qty', 18, 3)->nullable()->after('challan_date');
            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->index(['job_card_id', 'status']);
        });
    }
};
