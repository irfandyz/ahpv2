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
        Schema::create('vendor_order_credits', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number');
            $table->integer('total_cost');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->enum('status', ['unpaid', 'paid', 'partially_paid', 'pending_approval'])->default('unpaid');
            $table->timestamps();
        });

        Schema::create('vendor_order_credit_cost_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_order_credit_id')->constrained('vendor_order_credits');
            $table->foreignId('order_cost_id')->constrained('order_costs');
            $table->integer('total_cost');
            $table->timestamps();
        });
        
        Schema::create('vendor_order_credit_details', function (Blueprint $table) {
            $table->id();
            // for proposal
            $table->foreignId('vendor_order_credit_id')->constrained('vendor_order_credits');
            $table->text('description')->nullable();
            $table->date('date');
            $table->integer('amount');
            $table->string('file')->nullable();
            
            // for approval
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->text('approval_note')->nullable();
            $table->string('approval_file')->nullable();
            $table->date('approved_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_order_credit_details');
        Schema::dropIfExists('vendor_order_credit_cost_orders');
        Schema::dropIfExists('vendor_order_credits');
    }       
};
