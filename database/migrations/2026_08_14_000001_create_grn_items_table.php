<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grn_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('grn_id');
            $table->unsignedBigInteger('po_item_id')->nullable();
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('grade_id')->nullable();
            $table->decimal('received_qty', 18, 3);
            $table->string('commercial_unit', 50)->nullable();
            $table->decimal('commercial_qty', 18, 3)->nullable();
            $table->decimal('rate', 18, 2)->nullable();
            $table->string('batch_no', 100)->default('GENERAL');
            $table->string('heat_no', 100)->default('NA');
            $table->boolean('heat_verified')->default(false);
            $table->string('serial_no', 100)->default('NA');
            $table->unsignedBigInteger('location_id');
            $table->decimal('accepted_qty', 18, 3)->nullable();
            $table->decimal('rejected_qty', 18, 3)->nullable();
            $table->decimal('short_qty', 18, 3)->nullable();
            $table->unsignedBigInteger('inspected_by')->nullable();
            $table->dateTime('inspected_at')->nullable();
            $table->unsignedBigInteger('test_report_id')->nullable();
            $table->unsignedBigInteger('stock_movement_id')->nullable();
            $table->tinyInteger('line_status')->default(0);
            $table->text('remark')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('grn_id')->references('id')->on('grn')->onDelete('cascade');
            $table->foreign('po_item_id')->references('id')->on('purchase_order_items')->onDelete('restrict');
            $table->foreign('location_id')->references('id')->on('location_master')->onDelete('restrict');
            $table->index('item_id');
            $table->index('grade_id');
            $table->index('test_report_id');
            $table->index('stock_movement_id');
            $table->index('line_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grn_items');
    }
};
