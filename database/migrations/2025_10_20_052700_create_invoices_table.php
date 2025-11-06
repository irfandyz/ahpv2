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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number');
            $table->date('date');
            $table->foreignId('customer_id')->constrained('customers');
            $table->integer('total_amount')->default(0);
            $table->enum('type', ['cash', 'term_of_payment'])->default('term_of_payment');
            $table->enum('status', ['pending', 'paid', 'partially_paid'])->default('pending');

            $table->integer('due_date')->nullable(); // in days
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->foreignId('order_id')->constrained('orders');
            $table->integer('amount');
            $table->string('unit')->nullable(); // unit moda / plate number fleet
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_debits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->string('file')->nullable();
            $table->string('description')->nullable();
            $table->integer('amount');
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_orders');
        Schema::dropIfExists('invoice_debits');
        Schema::dropIfExists('invoices');
    }
};
