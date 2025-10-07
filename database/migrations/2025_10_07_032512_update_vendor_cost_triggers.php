<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop existing triggers first
        DB::unprepared('DROP TRIGGER IF EXISTS vendor_costs_total_cost_trigger;');
        DB::unprepared('DROP TRIGGER IF EXISTS vendor_costs_total_cost_update_trigger;');

        // Create updated triggers with new cost breakdown
        if (DB::getDriverName() === 'sqlite') {
            // SQLite compatible triggers
            DB::unprepared('
                CREATE TRIGGER vendor_costs_total_cost_trigger
                AFTER INSERT ON expedition_cost_vendors
                FOR EACH ROW
                BEGIN
                    UPDATE expedition_cost_vendors 
                    SET total_cost = COALESCE(NEW.origin_cost, 0) + 
                                    COALESCE(NEW.freight_cost, 0) + 
                                    COALESCE(NEW.destination_cost, 0) + 
                                    COALESCE(NEW.insurance_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0),
                        sales_total = COALESCE(NEW.origin_cost, 0) + 
                                    COALESCE(NEW.freight_cost, 0) + 
                                    COALESCE(NEW.destination_cost, 0) + 
                                    COALESCE(NEW.insurance_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0) + 
                                    COALESCE(NEW.sales_amount, 0)
                    WHERE id = NEW.id;
                END;
            ');

            DB::unprepared('
                CREATE TRIGGER vendor_costs_total_cost_update_trigger
                AFTER UPDATE ON expedition_cost_vendors
                FOR EACH ROW
                BEGIN
                    UPDATE expedition_cost_vendors 
                    SET total_cost = COALESCE(NEW.origin_cost, 0) + 
                                    COALESCE(NEW.freight_cost, 0) + 
                                    COALESCE(NEW.destination_cost, 0) + 
                                    COALESCE(NEW.insurance_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0),
                        sales_total = COALESCE(NEW.origin_cost, 0) + 
                                    COALESCE(NEW.freight_cost, 0) + 
                                    COALESCE(NEW.destination_cost, 0) + 
                                    COALESCE(NEW.insurance_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0) + 
                                    COALESCE(NEW.sales_amount, 0)
                    WHERE id = NEW.id;
                END;
            ');
        } else {
            // MySQL/MariaDB compatible triggers
            DB::unprepared('
                CREATE TRIGGER vendor_costs_total_cost_trigger
                BEFORE INSERT ON expedition_cost_vendors
                FOR EACH ROW
                SET NEW.total_cost = COALESCE(NEW.origin_cost, 0) + 
                                    COALESCE(NEW.freight_cost, 0) + 
                                    COALESCE(NEW.destination_cost, 0) + 
                                    COALESCE(NEW.insurance_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0),
                    NEW.sales_total = COALESCE(NEW.origin_cost, 0) + 
                                    COALESCE(NEW.freight_cost, 0) + 
                                    COALESCE(NEW.destination_cost, 0) + 
                                    COALESCE(NEW.insurance_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0) + 
                                    COALESCE(NEW.sales_amount, 0);
            ');

            DB::unprepared('
                CREATE TRIGGER vendor_costs_total_cost_update_trigger
                BEFORE UPDATE ON expedition_cost_vendors
                FOR EACH ROW
                SET NEW.total_cost = COALESCE(NEW.origin_cost, 0) + 
                                    COALESCE(NEW.freight_cost, 0) + 
                                    COALESCE(NEW.destination_cost, 0) + 
                                    COALESCE(NEW.insurance_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0),
                    NEW.sales_total = COALESCE(NEW.origin_cost, 0) + 
                                    COALESCE(NEW.freight_cost, 0) + 
                                    COALESCE(NEW.destination_cost, 0) + 
                                    COALESCE(NEW.insurance_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0) + 
                                    COALESCE(NEW.sales_amount, 0);
            ');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop updated triggers
        DB::unprepared('DROP TRIGGER IF EXISTS vendor_costs_total_cost_update_trigger;');
        DB::unprepared('DROP TRIGGER IF EXISTS vendor_costs_total_cost_trigger;');

        // Restore original triggers
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('
                CREATE TRIGGER vendor_costs_total_cost_trigger
                AFTER INSERT ON expedition_cost_vendors
                FOR EACH ROW
                BEGIN
                    UPDATE expedition_cost_vendors 
                    SET total_cost = COALESCE(NEW.vendor_cost, 0) + 
                                    COALESCE(NEW.deposit_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0)
                    WHERE id = NEW.id;
                END;
            ');

            DB::unprepared('
                CREATE TRIGGER vendor_costs_total_cost_update_trigger
                AFTER UPDATE ON expedition_cost_vendors
                FOR EACH ROW
                BEGIN
                    UPDATE expedition_cost_vendors 
                    SET total_cost = COALESCE(NEW.vendor_cost, 0) + 
                                    COALESCE(NEW.deposit_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0)
                    WHERE id = NEW.id;
                END;
            ');
        } else {
            DB::unprepared('
                CREATE TRIGGER vendor_costs_total_cost_trigger
                BEFORE INSERT ON expedition_cost_vendors
                FOR EACH ROW
                SET NEW.total_cost = COALESCE(NEW.vendor_cost, 0) + 
                                    COALESCE(NEW.deposit_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0);
            ');

            DB::unprepared('
                CREATE TRIGGER vendor_costs_total_cost_update_trigger
                BEFORE UPDATE ON expedition_cost_vendors
                FOR EACH ROW
                SET NEW.total_cost = COALESCE(NEW.vendor_cost, 0) + 
                                    COALESCE(NEW.deposit_cost, 0) + 
                                    COALESCE(NEW.other_cost, 0);
            ');
        }
    }
};
