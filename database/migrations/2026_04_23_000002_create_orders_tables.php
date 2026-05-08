<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('consignee_id')->nullable()->constrained('consignees');
            $table->foreignId('industry_sector_id')->constrained('industry_sectors');
            $table->string('industry_sector_notes')->nullable();
            $table->enum('route_type', ['one_way', 'round_trip', 'daily'])->default('one_way');
            $table->string('route_notes')->nullable();
            $table->enum('status', ['delivery_order', 'pick_up', 'on_going', 'delivered', 'cancelled'])->default('delivery_order');
            $table->enum('payment_status', ['pending', 'invoiced', 'paid', 'partially_paid'])->default('pending');
            $table->string('load');
            $table->text('load_notes')->nullable();

            $table->date('etd');
            $table->date('eta');
            $table->string('origin');
            $table->string('destination');
            $table->integer('distance');
            $table->text('description')->nullable();
            
            $table->integer('sales_amount')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('order_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->string('moda');
            $table->string('type_unit')->nullable();
            $table->enum('type', ['vendor', 'fleet'])->default('vendor');
            $table->foreignId('vendor_id')->nullable()->constrained('vendors');
            $table->string('vendor_plate_number')->nullable();
            $table->string('vendor_driver_name')->nullable();
            $table->foreignId('fleet_id')->nullable()->constrained('fleets');
            $table->foreignId('driver_id')->nullable()->constrained('drivers');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('order_cost_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_cost_id')->constrained('order_costs');
            $table->string('name');
            $table->integer('amount');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('order_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->string('file');
            $table->string('original_name')->nullable();
            $table->enum('type', ['image', 'video', 'document']);
            $table->integer('sort_order')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('order_charge_canceleds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('amount');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_charge_canceleds');
        Schema::dropIfExists('order_attachments');
        Schema::dropIfExists('order_cost_details');
        Schema::dropIfExists('order_costs');
        Schema::dropIfExists('orders');
    }
};
