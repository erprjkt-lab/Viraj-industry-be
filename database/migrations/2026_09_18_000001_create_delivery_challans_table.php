<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_challans', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('challan_number', 30)->unique();
            $table->unsignedBigInteger('party_id');
            $table->string('party_state_code', 2)->nullable();
            $table->string('gstin', 20)->nullable();
            $table->string('gst_type')->nullable();
            $table->date('challan_date');
            $table->string('vehicle_no', 30)->nullable();
            $table->string('lr_no', 30)->nullable();
            $table->date('lr_date')->nullable();
            $table->string('transporter_name', 100)->nullable();
            $table->string('status')->default('DISPATCHED');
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
        Schema::dropIfExists('delivery_challans');
    }
};
