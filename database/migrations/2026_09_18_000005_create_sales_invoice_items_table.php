<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_invoice_items', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('sales_invoice_id');
            $table->unsignedBigInteger('delivery_challan_item_id')->nullable();
            $table->unsignedBigInteger('item_id')->default(0);
            $table->unsignedBigInteger('uom_id')->default(0);
            $table->decimal('qty', 18, 4)->default(0);
            $table->decimal('rate', 18, 4)->default(0);
            $table->decimal('challan_rate', 18, 4)->nullable();
            $table->decimal('discount_percent', 10, 4)->default(0);
            $table->decimal('discount_amount', 18, 4)->default(0);
            $table->decimal('tax_percent', 10, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('line_total', 18, 4)->default(0);
            $table->text('item_remark')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('sales_invoice_id')
                ->references('id')->on('sales_invoices')
                ->onDelete('cascade');

            $table->foreign('delivery_challan_item_id')
                ->references('id')->on('delivery_challan_items')
                ->onDelete('restrict');

            $table->index('item_id');
            $table->index('uom_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_invoice_items');
    }
};
