<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A movement out of the job card's LAST route step now means "received into
     * store" instead of "to the next process" — to_process_id becomes null for
     * that case (no FK row to point at), and stock_movement_id records the stock
     * movement created, so it can be reversed like any other.
     */
    public function up(): void
    {
        $constraint = $this->foreignKeyName();

        Schema::table('job_card_movements', function ($table) use ($constraint) {
            $table->dropForeign($constraint);
        });

        DB::statement('ALTER TABLE job_card_movements MODIFY to_process_id BIGINT UNSIGNED NULL');

        Schema::table('job_card_movements', function ($table) {
            $table->foreign('to_process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->unsignedBigInteger('stock_movement_id')->nullable()->after('moved_by');
            $table->foreign('stock_movement_id')->references('id')->on('stock_movement')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('job_card_movements', function ($table) {
            $table->dropForeign(['stock_movement_id']);
            $table->dropColumn('stock_movement_id');
        });

        $constraint = $this->foreignKeyName();

        Schema::table('job_card_movements', function ($table) use ($constraint) {
            $table->dropForeign($constraint);
        });

        DB::statement('ALTER TABLE job_card_movements MODIFY to_process_id BIGINT UNSIGNED NOT NULL');

        Schema::table('job_card_movements', function ($table) {
            $table->foreign('to_process_id')->references('id')->on('processes')->onDelete('restrict');
        });
    }

    protected function foreignKeyName(): string
    {
        return DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'job_card_movements')
            ->where('COLUMN_NAME', 'to_process_id')
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->value('CONSTRAINT_NAME');
    }
};
