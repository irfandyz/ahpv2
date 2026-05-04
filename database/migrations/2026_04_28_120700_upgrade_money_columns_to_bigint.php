<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        // For SQLite, altering column types is non-trivial and usually done via table rebuild.
        // This project runs on MySQL in production/dev, so we only apply on MySQL.
        if ($driver !== 'mysql') {
            return;
        }

        // Orders
        DB::statement('ALTER TABLE `orders` MODIFY `sales_amount` BIGINT NULL');

        // Order costs
        DB::statement('ALTER TABLE `order_cost_details` MODIFY `amount` BIGINT NOT NULL');
        DB::statement('ALTER TABLE `order_charge_canceleds` MODIFY `amount` BIGINT NOT NULL');

        // Invoices
        DB::statement('ALTER TABLE `invoices` MODIFY `total_amount` BIGINT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE `invoice_orders` MODIFY `amount` BIGINT NOT NULL');
        DB::statement('ALTER TABLE `invoice_debits` MODIFY `amount` BIGINT NOT NULL');

        // Vendor order credits
        DB::statement('ALTER TABLE `vendor_order_credits` MODIFY `total_cost` BIGINT NOT NULL');
        DB::statement('ALTER TABLE `vendor_order_credit_cost_orders` MODIFY `total_cost` BIGINT NOT NULL');
        DB::statement('ALTER TABLE `vendor_order_credit_details` MODIFY `amount` BIGINT NOT NULL');

        // Overheads
        DB::statement('ALTER TABLE `overheads` MODIFY `amount` BIGINT NOT NULL');

        // Payroll
        DB::statement('ALTER TABLE `employees` MODIFY `salary` BIGINT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE `employees` MODIFY `allowance` BIGINT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE `employees` MODIFY `insurance` BIGINT NOT NULL DEFAULT 0');

        DB::statement('ALTER TABLE `payrolls` MODIFY `basic_salary` BIGINT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE `payrolls` MODIFY `allowance` BIGINT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE `payrolls` MODIFY `insurance` BIGINT NOT NULL DEFAULT 0');
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver !== 'mysql') {
            return;
        }

        // Revert back to INT where previously used.
        DB::statement('ALTER TABLE `orders` MODIFY `sales_amount` INT NULL');

        DB::statement('ALTER TABLE `order_cost_details` MODIFY `amount` INT NOT NULL');
        DB::statement('ALTER TABLE `order_charge_canceleds` MODIFY `amount` INT NOT NULL');

        DB::statement('ALTER TABLE `invoices` MODIFY `total_amount` INT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE `invoice_orders` MODIFY `amount` INT NOT NULL');
        DB::statement('ALTER TABLE `invoice_debits` MODIFY `amount` INT NOT NULL');

        DB::statement('ALTER TABLE `vendor_order_credits` MODIFY `total_cost` INT NOT NULL');
        DB::statement('ALTER TABLE `vendor_order_credit_cost_orders` MODIFY `total_cost` INT NOT NULL');
        DB::statement('ALTER TABLE `vendor_order_credit_details` MODIFY `amount` INT NOT NULL');

        DB::statement('ALTER TABLE `overheads` MODIFY `amount` INT NOT NULL');

        DB::statement('ALTER TABLE `employees` MODIFY `salary` INT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE `employees` MODIFY `allowance` INT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE `employees` MODIFY `insurance` INT NOT NULL DEFAULT 0');

        DB::statement('ALTER TABLE `payrolls` MODIFY `basic_salary` INT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE `payrolls` MODIFY `allowance` INT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE `payrolls` MODIFY `insurance` INT NOT NULL DEFAULT 0');
    }
};
