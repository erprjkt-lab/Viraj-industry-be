<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_quotation_items', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('sales_quotation_id');
            $table->unsignedBigInteger('sales_enquiry_item_id')->nullable();
            $table->unsignedBigInteger('item_id')->default(0);
            $table->unsignedBigInteger('uom_id')->default(0);
            $table->decimal('qty', 18, 4)->default(0);
            $table->decimal('rate', 18, 4)->default(0);
            $table->decimal('tool_cost', 18, 4)->nullable();
            $table->decimal('gauge_cost', 18, 4)->nullable();
            $table->decimal('sample_cost', 18, 4)->nullable();
            $table->decimal('discount_percent', 10, 4)->default(0);
            $table->decimal('discount_amount', 18, 4)->default(0);
            $table->decimal('tax_percent', 10, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('line_total', 18, 4)->default(0);
            $table->string('delivery_time', 50)->nullable();
            $table->string('drawing_rev_no', 20)->nullable();
            $table->text('item_remark')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('sales_quotation_id')
                ->references('id')->on('sales_quotations')
                ->onDelete('cascade');

            $table->foreign('sales_enquiry_item_id')
                ->references('id')->on('sales_enquiry_items')
                ->nullOnDelete();

            $table->index('item_id');
            $table->index('uom_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_quotation_items');
    }
};
