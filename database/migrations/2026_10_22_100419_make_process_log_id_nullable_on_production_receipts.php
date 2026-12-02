<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A production receipt used to be created 1:1 with the process log that
     * triggered it. Now a receipt can also be created manually via
     * ProductionReceiptService::receive(), not tied to any single log — so
     * process_log_id must become nullable.
     */
    public function up(): void
    {
        $constraint = $this->foreignKeyName();

        Schema::table('production_receipts', function ($table) use ($constraint) {
            $table->dropForeign($constraint);
        });

        DB::statement('ALTER TABLE production_receipts MODIFY process_log_id BIGINT UNSIGNED NULL');

        Schema::table('production_receipts', function ($table) {
            $table->foreign('process_log_id')->references('id')->on('process_logs')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        $constraint = $this->foreignKeyName();

        Schema::table('production_receipts', function ($table) use ($constraint) {
            $table->dropForeign($constraint);
        });

        DB::statement('ALTER TABLE production_receipts MODIFY process_log_id BIGINT UNSIGNED NOT NULL');

        Schema::table('production_receipts', function ($table) {
            $table->foreign('process_log_id')->references('id')->on('process_logs')->onDelete('restrict');
        });
    }

    protected function foreignKeyName(): string
    {
        return DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'production_receipts')
            ->where('COLUMN_NAME', 'process_log_id')
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->value('CONSTRAINT_NAME');
    }
};
