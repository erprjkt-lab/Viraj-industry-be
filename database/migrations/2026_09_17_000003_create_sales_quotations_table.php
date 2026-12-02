<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_quotations', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('quotation_number', 30)->unique();
            $table->unsignedBigInteger('sales_enquiry_id')->nullable();
            $table->unsignedBigInteger('party_id');
            $table->string('party_state_code', 2)->nullable();
            $table->string('gstin', 20)->nullable();
            $table->string('gst_type')->nullable();
            $table->date('quotation_date');
            $table->date('valid_until')->nullable();
            $table->unsignedInteger('revision_no')->default(1);
            $table->unsignedBigInteger('previous_quotation_id')->nullable();
            $table->string('status')->default('DRAFT');
            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('sales_enquiry_id')
                ->references('id')->on('sales_enquiries')
                ->nullOnDelete();

            $table->foreign('party_id')
                ->references('id')->on('party_master')
                ->onDelete('restrict');

            $table->foreign('previous_quotation_id')
                ->references('id')->on('sales_quotations')
                ->nullOnDelete();

            $table->index('party_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_quotations');
    }
};
