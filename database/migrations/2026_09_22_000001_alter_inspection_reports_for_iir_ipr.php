<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inspection_reports', function (Blueprint $table) {
            $table->tinyInteger('report_type')->default(2)->after('id');
            $table->unsignedBigInteger('grn_id')->nullable()->after('job_card_id');
            $table->unsignedBigInteger('grn_item_id')->nullable()->after('grn_id');
            $table->unsignedInteger('sampling_qty')->nullable()->after('item_revision');

            $table->foreign('grn_id')->references('id')->on('grn')->onDelete('restrict');
            $table->foreign('grn_item_id')->references('id')->on('grn_items')->onDelete('restrict');
            $table->index('report_type');
        });

        DB::statement('ALTER TABLE inspection_reports MODIFY job_card_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE inspection_reports MODIFY process_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        Schema::table('inspection_reports', function (Blueprint $table) {
            $table->dropForeign(['grn_id']);
            $table->dropForeign(['grn_item_id']);
            $table->dropIndex(['report_type']);
            $table->dropColumn(['report_type', 'grn_id', 'grn_item_id', 'sampling_qty']);
        });

        DB::statement('ALTER TABLE inspection_reports MODIFY job_card_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE inspection_reports MODIFY process_id BIGINT UNSIGNED NOT NULL');
    }
};
