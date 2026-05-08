<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->dateTime('etd_est');
            $table->dateTime('etd_act')->nullable()->comment('ETA Pool');
            $table->dateTime('eta_est')->comment('SLA');
            $table->dateTime('eta_act')->nullable();
            $table->string('origin');
            $table->string('destination');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `orders` MODIFY `etd` DATE NULL');
            DB::statement('ALTER TABLE `orders` MODIFY `eta` DATE NULL');
            DB::statement('ALTER TABLE `orders` MODIFY `origin` VARCHAR(255) NULL');
            DB::statement('ALTER TABLE `orders` MODIFY `destination` VARCHAR(255) NULL');
            DB::statement('ALTER TABLE `orders` MODIFY `distance` INT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_schedules');
    }
};
