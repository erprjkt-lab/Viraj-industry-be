<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('order_number', 30)->unique();
            $table->unsignedBigInteger('sales_quotation_id')->nullable();
            $table->unsignedBigInteger('party_id');
            $table->string('party_state_code', 2)->nullable();
            $table->string('gstin', 20)->nullable();
            $table->string('gst_type')->nullable();
            $table->date('order_date');
            $table->string('customer_po_no', 50)->nullable();
            $table->date('customer_po_date')->nullable();
            $table->string('status')->default('DRAFT');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('sales_quotation_id')
                ->references('id')->on('sales_quotations')
                ->nullOnDelete();

            $table->foreign('party_id')
                ->references('id')->on('party_master')
                ->onDelete('restrict');

            $table->index('party_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_orders');
    }
};
