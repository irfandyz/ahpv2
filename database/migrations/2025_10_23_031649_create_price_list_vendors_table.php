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
        Schema::create('price_list_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors');
            $table->string('origin');
            $table->string('destination');
            $table->integer('price_per_kg');
            $table->integer('price_per_unit');
            $table->string('unit_type');
            $table->integer('min_weight_kg');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('price_lists', function (Blueprint $table) {
            $table->id();
            $table->string('origin');
            $table->string('destination');
            $table->integer('price_per_kg');
            $table->integer('price_per_unit');
            $table->string('unit_type');
            $table->integer('min_weight_kg');
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('price_lists');
        Schema::dropIfExists('price_list_vendors');
    }
};
