<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('purchase_order_id');
            $table->unsignedBigInteger('supplier_quotation_item_id')->nullable();
            $table->unsignedBigInteger('purchase_enquiry_item_id')->nullable();
            $table->unsignedBigInteger('item_id')->default(0);
            $table->decimal('ordered_qty', 18, 4)->default(0);
            $table->unsignedBigInteger('uom_id')->default(0);
            $table->decimal('rate', 18, 4)->default(0);
            $table->decimal('discount_percent', 10, 4)->default(0);
            $table->decimal('discount_amount', 18, 4)->default(0);
            $table->decimal('tax_percent', 10, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('line_total', 18, 4)->default(0);
            $table->date('delivery_date')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('purchase_order_id')
                ->references('id')->on('purchase_orders')
                ->onDelete('cascade');

            $table->foreign('supplier_quotation_item_id')
                ->references('id')->on('supplier_quotation_items')
                ->nullOnDelete();

            $table->foreign('purchase_enquiry_item_id')
                ->references('id')->on('purchase_enquiry_items')
                ->nullOnDelete();

            $table->index('item_id');
            $table->index('uom_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
    }
};
