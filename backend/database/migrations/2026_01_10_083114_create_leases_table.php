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
        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_unit_id')->constrained()->cascadeOnDelete();
            $table->date('lease_start_date');
            $table->date('lease_end_date');
            $table->decimal('agreed_rent', 12, 2);
            $table->enum('rent_cycle', ['monthly', 'yearly']);
            $table->decimal('security_deposit', 12, 2)->default(0);
            $table->decimal('service_charge', 12, 2)->default(0);
            $table->enum('status', ['active', 'expired', 'terminated'])->default('active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leases');
    }
};
