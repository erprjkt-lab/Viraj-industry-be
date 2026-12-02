<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('furnace_log_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('furnace_log_id');
            $table->unsignedInteger('sr_no')->default(0);
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('heat_code', 100)->nullable();
            $table->decimal('melting_scrap_pct', 8, 3)->nullable();
            $table->decimal('melting_foundry_return_pct', 8, 3)->nullable();
            $table->decimal('melting_c', 8, 3)->nullable();
            $table->decimal('melting_si', 8, 3)->nullable();
            $table->decimal('melting_mn', 8, 3)->nullable();
            $table->decimal('furnace_temp', 8, 2)->nullable();
            $table->decimal('ce_meter', 8, 3)->nullable();
            $table->decimal('ce_c', 8, 3)->nullable();
            $table->decimal('ce_si', 8, 3)->nullable();
            $table->decimal('ce_h', 8, 3)->nullable();
            $table->string('mould_box_nos', 150)->nullable();
            $table->string('remarks', 255)->nullable();
            $table->time('loading_time')->nullable();
            $table->time('heating_time')->nullable();
            $table->time('pouring_time')->nullable();
            $table->unsignedInteger('sequence_no')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('furnace_log_id')->references('id')->on('furnace_logs')->onDelete('cascade');
            $table->foreign('item_id')->references('id')->on('item_master')->onDelete('set null');
            $table->index(['furnace_log_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('furnace_log_items');
    }
};
