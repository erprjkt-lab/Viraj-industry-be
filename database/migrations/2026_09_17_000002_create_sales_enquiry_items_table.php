<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_enquiry_items', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('sales_enquiry_id');
            $table->unsignedBigInteger('item_id')->default(0);
            $table->unsignedBigInteger('uom_id')->default(0);
            $table->decimal('qty', 18, 4)->default(0);
            $table->decimal('annual_volume', 18, 4)->nullable();
            $table->string('drawing_no', 50)->nullable();
            $table->string('process_route', 150)->nullable();
            $table->decimal('fg_weight', 12, 4)->nullable();
            $table->decimal('gross_weight', 12, 4)->nullable();
            $table->boolean('drawing_received')->default(false);
            $table->string('feasible_status')->default('PENDING');
            $table->text('item_remark')->nullable();
            $table->string('status')->default('OPEN');
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('sales_enquiry_id')
                ->references('id')->on('sales_enquiries')
                ->onDelete('cascade');

            $table->index('item_id');
            $table->index('uom_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_enquiry_items');
    }
};
