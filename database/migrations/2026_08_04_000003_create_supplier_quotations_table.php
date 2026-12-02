
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_quotations', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('purchase_enquiry_id');
            $table->unsignedBigInteger('purchase_enquiry_supplier_id')->nullable();
            $table->string('quotation_number', 30);
            $table->date('quotation_date');
            $table->date('valid_until')->nullable();
            $table->unsignedBigInteger('currency_id')->nullable();
            $table->text('payment_terms')->nullable();
            $table->text('delivery_terms')->nullable();
            $table->decimal('freight_amount', 18, 4)->default(0);
            $table->decimal('other_charges', 18, 4)->default(0);
            $table->decimal('total_amount', 18, 4)->default(0);
            $table->string('status')->default('RECEIVED');
            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('purchase_enquiry_id')
                ->references('id')->on('purchase_enquiries')
                ->onDelete('cascade');

            $table->foreign('purchase_enquiry_supplier_id')
                ->references('id')->on('purchase_enquiry_suppliers')
                ->nullOnDelete();

            $table->index('currency_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_quotations');
    }
};
