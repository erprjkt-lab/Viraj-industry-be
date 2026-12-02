<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_card_qty_revisions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id');
            $table->decimal('old_qty', 18, 3);
            $table->decimal('new_qty', 18, 3);
            $table->text('reason');
            $table->unsignedBigInteger('revised_by');
            $table->dateTime('revised_at');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->foreign('revised_by')->references('id')->on('employees')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_card_qty_revisions');
    }
};
