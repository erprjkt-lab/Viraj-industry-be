<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_card_challans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id');
            $table->string('challan_number', 30)->unique();
            $table->date('challan_date');
            $table->decimal('qty', 18, 3);
            $table->unsignedBigInteger('destination_party_id')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->foreign('destination_party_id')->references('id')->on('party_master')->onDelete('restrict');
            $table->index(['job_card_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_card_challans');
    }
};
