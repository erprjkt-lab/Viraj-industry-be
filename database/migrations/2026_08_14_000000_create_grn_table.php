<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grn', function (Blueprint $table) {
            $table->id();
            $table->string('grn_no', 30)->unique();
            $table->unsignedBigInteger('supplier_id');
            $table->string('supplier_doc_no', 100)->nullable();
            $table->date('supplier_doc_date')->nullable();
            $table->date('grn_date');
            $table->tinyInteger('status')->default(0);
            $table->text('remark')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('supplier_id')->references('id')->on('party_master')->onDelete('restrict');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grn');
    }
};
