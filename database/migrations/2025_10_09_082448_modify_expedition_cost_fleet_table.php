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
        Schema::table('expedition_cost_fleets', function (Blueprint $table) {
            $table->decimal('sales_percentage', 5, 2)->default(0)->after('sales_amount');
            $table->integer('sales_total')->default(0)->after('sales_percentage');
        });

        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expedition_cost_fleets', function (Blueprint $table) {
            $table->dropColumn([
                'sales_percentage',
                'sales_total'
            ]);
        });
    }
};