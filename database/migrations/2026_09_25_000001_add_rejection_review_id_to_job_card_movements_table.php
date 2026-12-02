<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_card_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('rejection_review_id')->nullable()->after('to_process_id');
            $table->foreign('rejection_review_id')->references('id')->on('rejection_reviews')->onDelete('restrict');
            $table->index('rejection_review_id');
        });
    }

    public function down(): void
    {
        Schema::table('job_card_movements', function (Blueprint $table) {
            $table->dropForeign(['rejection_review_id']);
            $table->dropColumn('rejection_review_id');
        });
    }
};
