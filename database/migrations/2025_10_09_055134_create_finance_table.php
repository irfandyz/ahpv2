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
            $table->foreignId('expedition_id')->constrained('expeditions');

            $table->string('invoice_number')->unique();
            $table->date('invoice_date');

            $table->integer('revenue')->nullable();
            $table->integer('cost')->nullable();

            $table->enum('type_credit', ['cash', 'top']);
            $table->enum('type_debit', ['cash', 'top']);
            $table->integer('due_date_credit')->nullable(); // in days - required if type is top (terms of payment)
            $table->integer('due_date_debit')->nullable(); // in days - required if type is top (terms of payment)

            $table->foreignId('created_by')->nullable()->constrained('users');

            $table->timestamps();
        });

        Schema::create('invoice_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->date('date');
            $table->integer('amount');
            $table->string('description')->nullable();
            $table->string('attachment')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });
        Schema::create('invoice_debits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->date('date');
            $table->integer('amount');
            $table->string('description')->nullable();
            $table->string('attachment')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('overhead_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('overheads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('date');
            $table->string('description')->nullable();
            $table->integer('amount');
            $table->foreignId('category_id')->constrained('overhead_categories');
            $table->foreignId('approved_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('overhead_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('overhead_id')->constrained('overheads');
            $table->string('image');
            $table->timestamps();
        });

        Schema::table('vendors', function (Blueprint $table) {
            $table->integer('due_date')->default(0)->after('area_service_coverage');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->integer('due_date')->default(0)->after('address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn('due_date');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('due_date');
        });
        
        Schema::dropIfExists('invoice_debits');
        Schema::dropIfExists('invoice_credits');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('overhead_images');
        Schema::dropIfExists('overheads');
        Schema::dropIfExists('overhead_categories');
    }
};
