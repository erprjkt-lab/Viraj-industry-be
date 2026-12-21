<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One heat (a furnace_log_items row) can be poured into several items, each
 * with its own heat code and mould boxes. The heat's readings and times stay
 * on furnace_log_items; these are its item rows.
 *
 * furnace_log_items.item_id / heat_code / mould_box_nos are kept and mirror
 * the first row, so code that reads a single item per heat keeps working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('furnace_log_item_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('furnace_log_item_id');
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('heat_code', 100)->nullable();
            $table->string('mould_box_nos', 150)->nullable();
            $table->unsignedInteger('sequence_no')->default(0);
            $table->timestamps();

            $table->foreign('furnace_log_item_id')->references('id')->on('furnace_log_items')->onDelete('cascade');
            $table->foreign('item_id')->references('id')->on('item_master')->onDelete('set null');
            $table->index(['furnace_log_item_id']);
            $table->index(['heat_code']);
        });

        // Each existing heat's single item becomes its first row.
        DB::statement(
            'INSERT INTO furnace_log_item_lines (furnace_log_item_id, item_id, heat_code, mould_box_nos, sequence_no, created_at, updated_at)
             SELECT id, item_id, heat_code, mould_box_nos, 1, NOW(), NOW()
             FROM furnace_log_items
             WHERE item_id IS NOT NULL OR heat_code IS NOT NULL OR mould_box_nos IS NOT NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('furnace_log_item_lines');
    }
};
