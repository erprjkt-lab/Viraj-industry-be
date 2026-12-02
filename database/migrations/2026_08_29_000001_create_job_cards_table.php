<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_cards', function (Blueprint $table) {
            $table->id();
            $table->string('job_card_number', 30)->unique();
            $table->date('job_card_date');
            $table->date('target_date');
            $table->unsignedBigInteger('party_id')->nullable();
            $table->unsignedBigInteger('item_id');
            $table->string('item_revision', 20)->nullable();
            $table->unsignedBigInteger('sales_order_line_id')->nullable();
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->decimal('ordered_qty', 18, 3);
            $table->tinyInteger('manufacturing_route')->default(1);
            $table->unsignedBigInteger('current_process_id')->nullable();
            $table->unsignedBigInteger('output_location_id');
            $table->tinyInteger('status')->default(0);
            $table->text('remark')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('party_id')->references('id')->on('party_master')->onDelete('restrict');
            $table->foreign('item_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->foreign('current_process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->foreign('output_location_id')->references('id')->on('location_master')->onDelete('restrict');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_cards');
    }
};
