<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rejection_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rejection_id');
            $table->decimal('reviewed_qty', 18, 3);
            $table->tinyInteger('decision');
            $table->tinyInteger('origin_type')->nullable();
            $table->unsignedBigInteger('machine_id')->nullable();
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->unsignedBigInteger('challan_item_id')->nullable();
            $table->unsignedBigInteger('rework_process_id')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->text('remark')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('rejection_id')->references('id')->on('rejections')->onDelete('restrict');
            $table->foreign('machine_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->foreign('vendor_id')->references('id')->on('party_master')->onDelete('restrict');
            $table->foreign('challan_item_id')->references('id')->on('job_card_challan_items')->onDelete('restrict');
            $table->foreign('rework_process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->foreign('reviewed_by')->references('id')->on('employees')->onDelete('restrict');
            $table->foreign('approved_by')->references('id')->on('employees')->onDelete('restrict');
            $table->index(['rejection_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rejection_reviews');
    }
};
