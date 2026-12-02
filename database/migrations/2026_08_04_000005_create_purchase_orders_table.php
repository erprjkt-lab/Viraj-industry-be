<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('po_number', 30)->unique();
            $table->date('po_date');
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('purchase_enquiry_id')->nullable();
            $table->unsignedBigInteger('purchase_enquiry_supplier_id')->nullable();
            $table->unsignedBigInteger('currency_id')->nullable();
            $table->text('payment_terms')->nullable();
            $table->text('delivery_terms')->nullable();
            $table->decimal('freight_amount', 18, 4)->default(0);
            $table->decimal('other_charges', 18, 4)->default(0);
            $table->decimal('taxable_amount', 18, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('net_amount', 18, 4)->default(0);
            $table->string('status')->default('DRAFT');
            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('purchase_enquiry_id')
                ->references('id')->on('purchase_enquiries')
                ->nullOnDelete();

            $table->foreign('purchase_enquiry_supplier_id')
                ->references('id')->on('purchase_enquiry_suppliers')
                ->nullOnDelete();

            $table->index('supplier_id');
            $table->index('currency_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};
