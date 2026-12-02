<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_invoice_id');
            $table->unsignedBigInteger('grn_item_id')->nullable();
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('uom_id');
            $table->decimal('qty', 18, 4);
            $table->decimal('rate', 18, 4);
            $table->decimal('grn_rate', 18, 4)->nullable();
            $table->decimal('discount_percent', 18, 4)->default(0);
            $table->decimal('discount_amount', 18, 4)->default(0);
            $table->decimal('tax_percent', 18, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('line_total', 18, 4)->default(0);
            $table->string('item_remark')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('purchase_invoice_id')->references('id')->on('purchase_invoices')->cascadeOnDelete();
            $table->foreign('grn_item_id')->references('id')->on('grn_items');
            $table->foreign('item_id')->references('id')->on('item_master');
            $table->foreign('uom_id')->references('id')->on('uoms');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_invoice_items');
    }
};
