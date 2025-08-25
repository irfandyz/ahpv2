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
        Schema::table('expedition_good_details', function (Blueprint $table) {
            // Add type column if it doesn't exist
            if (!Schema::hasColumn('expedition_good_details', 'type')) {
                $table->enum('type', ['quantity', 'volume'])->default('volume')->after('total_volume');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expedition_good_details', function (Blueprint $table) {
            if (Schema::hasColumn('expedition_good_details', 'type')) {
                $table->dropColumn('type');
            }
        });
    }
};
