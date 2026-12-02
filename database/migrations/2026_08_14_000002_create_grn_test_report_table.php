<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grn_test_report_v2', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('grn_item_id');
            $table->string('batch_no', 100)->nullable();
            $table->string('heat_no', 100)->nullable();
            $table->string('testing_agency', 150)->nullable();
            $table->string('test_type', 100)->nullable();
            $table->decimal('sample_qty', 12, 2)->nullable();
            $table->string('test_report_no', 100)->nullable();
            $table->string('test_result', 100)->nullable();
            $table->string('inspector_name', 150)->nullable();
            $table->string('certificate_file', 255)->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('grn_item_id')->references('id')->on('grn_items')->onDelete('cascade');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grn_test_report_v2');
    }
};
