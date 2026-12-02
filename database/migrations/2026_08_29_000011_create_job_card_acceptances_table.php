<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_card_acceptances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('movement_id');
            $table->decimal('accepted_qty', 18, 3);
            $table->decimal('short_qty', 18, 3)->default(0);
            $table->dateTime('accepted_at');
            $table->unsignedBigInteger('accepted_by');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('movement_id')->references('id')->on('job_card_movements')->onDelete('cascade');
            $table->foreign('accepted_by')->references('id')->on('employees')->onDelete('restrict');
            $table->unique('movement_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_card_acceptances');
    }
};
