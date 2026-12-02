<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_invoices', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('invoice_number', 30)->unique();
            $table->unsignedBigInteger('sales_order_id')->nullable();
            $table->unsignedBigInteger('party_id');
            $table->string('party_state_code', 2)->nullable();
            $table->string('gstin', 20)->nullable();
            $table->string('gst_type')->nullable();
            $table->date('invoice_date');
            $table->decimal('taxable_amount', 18, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('net_amount', 18, 4)->default(0);
            $table->string('status')->default('DRAFT');
            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('sales_order_id')
                ->references('id')->on('sales_orders')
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
        Schema::dropIfExists('sales_invoices');
    }
};
