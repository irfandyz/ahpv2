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
        Schema::table('expedition_cost_vendors', function (Blueprint $table) {
            $table->dropColumn('vendor_cost');
            $table->integer('origin_cost')->nullable()->after('tax_percentage');
            $table->integer('freight_cost')->nullable()->after('origin_cost');
            $table->integer('destination_cost')->nullable()->after('freight_cost');
            $table->integer('insurance_cost')->nullable()->after('destination_cost');

            $table->decimal('sales_percentage', 5, 2)->default(0)->after('sales_amount');
            $table->integer('sales_total')->default(0)->after('sales_percentage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expedition_cost_vendors', function (Blueprint $table) {
            // Kembalikan kolom vendor_cost yang dihapus
            $table->integer('vendor_cost')->nullable()->after('tax_percentage');
            
            // Hapus kolom yang ditambahkan
            $table->dropColumn([
                'origin_cost',
                'freight_cost', 
                'destination_cost',
                'insurance_cost',
                'sales_percentage',
                'sales_total'
            ]);
        });
    }
};
