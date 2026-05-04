<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overhead_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('color', 20)->default('#3B82F6');
            $table->enum('default_expense_type', ['cogs', 'opex'])->default('opex');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('overheads', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('overhead_category_id')->constrained('overhead_categories')->cascadeOnUpdate()->restrictOnDelete();
            $table->bigInteger('amount');
            $table->enum('expense_type', ['cogs', 'opex'])->default('opex');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('overhead_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('overhead_id')->constrained('overheads')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overhead_attachments');
        Schema::dropIfExists('overheads');
        Schema::dropIfExists('overhead_categories');
    }
};
