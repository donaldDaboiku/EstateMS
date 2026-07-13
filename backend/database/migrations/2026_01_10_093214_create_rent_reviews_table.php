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
        Schema::create('rent_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_unit_id')->constrained()->cascadeOnDelete();

            $table->decimal('old_rent', 12, 2);
            $table->decimal('new_rent', 12, 2);
            $table->decimal('increment_percentage', 5, 2);

            $table->string('reason')->nullable();
            $table->date('review_date');
            $table->date('next_review_date');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rent_reviews');
    }
};
