<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_enquiries', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('enquiry_number', 30)->unique();
            $table->date('enquiry_date');
            $table->date('enquiry_due_date')->nullable();
            $table->string('priority')->default('NORMAL');
            $table->string('status')->default('DRAFT');
            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_enquiries');
    }
};
