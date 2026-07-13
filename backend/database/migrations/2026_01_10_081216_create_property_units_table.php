<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('property_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('block_id')->constrained()->cascadeOnDelete();

            $table->string('unit_code');
            $table->string('unit_type');
            $table->integer('bedrooms');
            $table->integer('bathrooms');
            $table->decimal('size_sqm', 8, 2)->nullable();
            $table->integer('parking_slots')->default(0);
            $table->boolean('is_furnished')->default(false);

            $table->decimal('base_rent', 12, 2);
            $table->decimal('service_charge', 12, 2)->default(0);
            $table->enum('rent_cycle', ['monthly', 'yearly'])->default('yearly');
            $table->integer('rent_review_period')->default(12);
            $table->date('last_rent_review_date')->nullable();

            $table->string('electricity_meter_no')->nullable();
            $table->string('water_meter_no')->nullable();
            $table->string('gas_meter_no')->nullable();
            $table->enum('utility_billing_type', ['meter', 'flat', 'included'])->default('meter');

            $table->enum('status', ['available', 'occupied', 'maintenance'])->default('available');
            $table->text('remarks')->nullable();

            $table->timestamps();

            $table->unique(['estate_id', 'unit_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_units');
    }
};
