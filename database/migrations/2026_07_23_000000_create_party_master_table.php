<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('party_master', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('party_code', 20)->unique();
            $table->string('party_name', 150);
            $table->enum('business_type', ['Individual', 'Company'])->default('Company');
            $table->enum('role', ['customer', 'supplier', 'vendor'])->default('customer');
            $table->string('contact_person', 100)->nullable();
            $table->string('mobile', 15)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('website', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->unsignedBigInteger('country_id')->default(0);
            $table->unsignedBigInteger('state_id')->default(0);
            $table->string('city', 100)->nullable();
            $table->string('pincode', 10)->nullable();
            $table->string('gst_number', 20)->nullable();
            $table->enum('gst_type', ['Regular', 'Composition', 'Unregistered', 'Consumer', 'SEZ', 'Overseas'])->nullable();
            $table->string('pan_number', 10)->nullable();
            $table->string('tan_number', 10)->nullable();
            $table->string('aadhaar_number', 12)->nullable();
            $table->decimal('credit_limit', 15, 2)->default(0);
            $table->integer('credit_days')->default(0);
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->enum('balance_type', ['Dr', 'Cr'])->default('Dr');
            $table->string('payment_terms', 100)->nullable();
            $table->string('bank_name', 150)->nullable();
            $table->string('branch_name', 100)->nullable();
            $table->string('account_holder_name', 150)->nullable();
            $table->string('account_number', 30)->nullable();
            $table->string('ifsc_code', 50)->nullable();
            $table->string('upi_id', 100)->nullable();
            $table->string('service_category', 100)->nullable();
            $table->text('remarks')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['country_id', 'state_id']);
            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('party_master');
    }
};
