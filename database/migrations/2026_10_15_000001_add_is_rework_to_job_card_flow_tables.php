<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected array $tables = [
        'job_card_movements',
        'job_card_acceptances',
        'process_logs',
        'job_card_challan_requests',
        'job_card_challans',
        'job_card_challan_items',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->boolean('is_rework')->default(false)->index();
            });
        }

        // Backfill the one origin point that already distinguishes rework today.
        DB::table('job_card_movements')
            ->whereNotNull('rejection_review_id')
            ->update(['is_rework' => true]);
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('is_rework');
            });
        }
    }
};
