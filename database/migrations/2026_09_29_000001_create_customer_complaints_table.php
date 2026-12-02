<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_complaints', function (Blueprint $table) {
            $table->id();
            $table->string('complaint_number', 30)->unique();
            $table->date('complaint_date');
            $table->unsignedBigInteger('party_id');
            $table->unsignedBigInteger('sales_invoice_id')->nullable();
            $table->unsignedBigInteger('item_id');
            $table->string('defect_image')->nullable();
            $table->text('complaint_description');
            $table->boolean('product_returned')->default(false);
            $table->unsignedBigInteger('return_location_id')->nullable();
            $table->string('batch_no', 100)->nullable();
            $table->decimal('returned_qty', 18, 3)->nullable();
            $table->unsignedBigInteger('stock_movement_id')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('party_id')->references('id')->on('party_master')->onDelete('restrict');
            $table->foreign('sales_invoice_id')->references('id')->on('sales_invoices')->nullOnDelete();
            $table->foreign('return_location_id')->references('id')->on('location_master')->onDelete('restrict');
            $table->index('item_id');
            $table->index('stock_movement_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_complaints');
    }
};
