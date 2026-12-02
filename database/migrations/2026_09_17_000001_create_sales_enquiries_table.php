<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_enquiries', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('enquiry_number', 30)->unique();
            $table->date('enquiry_date');
            $table->unsignedBigInteger('party_id');
            $table->string('ref_by')->nullable();
            $table->string('ref_no')->nullable();
            $table->string('status')->default('OPEN');
            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('party_id')
                ->references('id')->on('party_master')
                ->onDelete('restrict');

            $table->index('party_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_enquiries');
    }
};
