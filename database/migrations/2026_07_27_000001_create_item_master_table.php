<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_master', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Common (all item types)
            // item_type: 1=Finished Goods, 2=Raw Material, 3=Consumables, 4=Machine, 5=Gauge & Instrument, 6=Packing Material
            $table->unsignedTinyInteger('item_type')->default(0);
            $table->string('item_code', 20)->unique();
            $table->string('item_name', 150);
            $table->unsignedBigInteger('category_id')->default(0);
            $table->string('brand', 100)->nullable();
            $table->unsignedBigInteger('uom_id')->default(0);
            $table->unsignedBigInteger('alternate_uom_id')->default(0);
            $table->string('hsn_code', 20)->nullable();
            $table->decimal('gst_percent', 5, 2)->default(0);
            $table->text('description')->nullable();
            $table->string('image', 255)->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->tinyInteger('status')->default(1);

            // Finished Goods
            $table->unsignedBigInteger('party_id')->default(0); // Customer
            $table->string('customer_part_no', 100)->nullable();
            $table->string('drawing_no', 100)->nullable();
            $table->string('drawing_revision', 50)->nullable();
            $table->string('drawing_file', 255)->nullable();
            $table->unsignedBigInteger('material_grade')->default(0); // shared with Raw Material
            $table->decimal('weight', 10, 3)->default(0);

            // Raw Material
            $table->string('material_type', 100)->nullable();
            $table->string('shape', 50)->nullable();
            $table->decimal('diameter', 10, 3)->default(0);
            $table->decimal('width', 10, 3)->default(0);
            $table->decimal('thickness', 10, 3)->default(0);
            $table->decimal('length', 10, 3)->default(0);
            $table->decimal('density', 10, 3)->default(0);
            $table->string('color', 50)->nullable();

            // Machine (item_code/item_name double as Machine Code/Machine Name)
            $table->string('machine_make', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->string('capacity', 100)->nullable();
            $table->string('power_rating', 100)->nullable();
            $table->date('installation_date')->nullable();
            $table->date('purchase_date')->nullable();
            $table->date('warranty_expiry')->nullable();
            $table->date('amc_expiry')->nullable();
            $table->string('maintenance_interval', 100)->nullable();
            $table->string('machine_location', 150)->nullable();

            // Gauge & Instrument (item_code/item_name double as Item code/Name)
            $table->string('gauge_type', 100)->nullable();
            $table->string('instrument_range', 100)->nullable();
            $table->string('accuracy', 100)->nullable();
            $table->string('least_count', 100)->nullable();
            $table->string('calibration_frequency', 100)->nullable();
            $table->date('calibration_due_date')->nullable();
            $table->string('certificate_number', 100)->nullable();
            $table->string('manufacturer', 150)->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('item_type');
            $table->index('category_id');
            $table->index('uom_id');
            $table->index('party_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_master');
    }
};
