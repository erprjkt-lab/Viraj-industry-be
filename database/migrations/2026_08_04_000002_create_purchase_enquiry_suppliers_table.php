<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_enquiry_suppliers', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('purchase_enquiry_id');
            $table->unsignedBigInteger('supplier_id');
            $table->string('supplier_status')->default('PENDING');
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('response_received_at')->nullable();
            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('purchase_enquiry_id')
                ->references('id')->on('purchase_enquiries')
                ->onDelete('cascade');

            $table->index('supplier_id');
            $table->unique(['purchase_enquiry_id', 'supplier_id'], 'pe_suppliers_enquiry_supplier_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_enquiry_suppliers');
    }
};
