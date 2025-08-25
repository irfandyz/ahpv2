<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedIndustrySectors();
        $this->seedConsignees();
        $this->seedRoutes();
        $this->seedFleetTypes();
        $this->seedCustomers();
        $this->seedVendors();
        $this->seedFleets();
        $this->seedDrivers();
        $this->seedExpeditions();
    }



    private function seedIndustrySectors(): void
    {
        $sectors = [
            ['name' => 'Manufacturing', 'description' => 'Industrial manufacturing sector'],
            ['name' => 'Retail', 'description' => 'Retail and consumer goods'],
            ['name' => 'Construction', 'description' => 'Construction and building materials'],
            ['name' => 'Agriculture', 'description' => 'Agricultural products and supplies'],
            ['name' => 'Technology', 'description' => 'Technology and electronics'],
        ];

        foreach ($sectors as $sector) {
            DB::table('industry_sectors')->insert([
                'name' => $sector['name'],
                'description' => $sector['description'],
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }
    }

    private function seedConsignees(): void
    {
        $consignees = [
            ['company' => 'PT Maju Bersama', 'address' => 'Jl. Sudirman No. 123, Jakarta Pusat', 'phone' => '021-5550123', 'email' => 'info@majubersama.com'],
            ['company' => 'CV Sukses Mandiri', 'address' => 'Jl. Asia Afrika No. 45, Bandung', 'phone' => '022-5550456', 'email' => 'contact@suksesmandiri.co.id'],
            ['company' => 'UD Jaya Abadi', 'address' => 'Jl. Basuki Rahmat No. 67, Surabaya', 'phone' => '031-5550789', 'email' => 'jayaabadi@yahoo.com'],
            ['company' => 'PT Global Logistics', 'address' => 'Jl. Gatot Subroto No. 89, Medan', 'phone' => '061-5550321', 'email' => 'info@globallogistics.id'],
            ['company' => 'CV Mitra Sejati', 'address' => 'Jl. Pandanaran No. 12, Semarang', 'phone' => '024-5550654', 'email' => 'mitrasejati@gmail.com'],
        ];

        foreach ($consignees as $consignee) {
            DB::table('consignees')->insert([
                'company' => $consignee['company'],
                'address' => $consignee['address'],
                'phone' => $consignee['phone'],
                'email' => $consignee['email'],
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }
    }

    private function seedRoutes(): void
    {
        $routes = [
            ['code' => 'JKT-SBY', 'name' => 'Jakarta - Surabaya', 'description' => 'Route dari Jakarta ke Surabaya', 'ratio_cost' => 750],
            ['code' => 'JKT-BDG', 'name' => 'Jakarta - Bandung', 'description' => 'Route dari Jakarta ke Bandung', 'ratio_cost' => 150],
            ['code' => 'SBY-MLG', 'name' => 'Surabaya - Malang', 'description' => 'Route dari Surabaya ke Malang', 'ratio_cost' => 90],
            ['code' => 'MDN-PKB', 'name' => 'Medan - Pekanbaru', 'description' => 'Route dari Medan ke Pekanbaru', 'ratio_cost' => 300],
            ['code' => 'SMG-SLO', 'name' => 'Semarang - Solo', 'description' => 'Route dari Semarang ke Solo', 'ratio_cost' => 60],
        ];

        foreach ($routes as $route) {
            DB::table('routes')->insert([
                'code' => $route['code'],
                'name' => $route['name'],
                'description' => $route['description'],
                'ratio_cost' => $route['ratio_cost'],
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }
    }

    private function seedFleetTypes(): void
    {
        $types = [
            ['name' => 'Truck', 'description' => 'Heavy duty truck for large cargo'],
            ['name' => 'Pickup', 'description' => 'Light pickup truck for small cargo'],
            ['name' => 'Container', 'description' => 'Container truck for shipping containers'],
        ];

        foreach ($types as $type) {
            DB::table('fleet_types')->insert([
                'name' => $type['name'],
                'description' => $type['description'],
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }
    }

    private function seedCustomers(): void
    {
        $customers = [
            ['name' => 'PT Maju Bersama', 'address' => 'Jl. Sudirman No. 123, Jakarta Pusat', 'phone' => '021-5550123', 'email' => 'info@majubersama.com', 'npwp' => '01.234.567.8-123.000', 'pic_name' => 'Budi Santoso', 'pic_phone' => '081234567890'],
            ['name' => 'CV Sukses Mandiri', 'address' => 'Jl. Asia Afrika No. 45, Bandung', 'phone' => '022-5550456', 'email' => 'contact@suksesmandiri.co.id', 'npwp' => '02.345.678.9-234.000', 'pic_name' => 'Siti Rahayu', 'pic_phone' => '081234567891'],
            ['name' => 'UD Jaya Abadi', 'address' => 'Jl. Basuki Rahmat No. 67, Surabaya', 'phone' => '031-5550789', 'email' => 'jayaabadi@yahoo.com', 'npwp' => '03.456.789.0-345.000', 'pic_name' => 'Ahmad Hidayat', 'pic_phone' => '081234567892'],
            ['name' => 'PT Global Logistics', 'address' => 'Jl. Gatot Subroto No. 89, Medan', 'phone' => '061-5550321', 'email' => 'info@globallogistics.id', 'npwp' => '04.567.890.1-456.000', 'pic_name' => 'Dewi Sartika', 'pic_phone' => '081234567893'],
            ['name' => 'CV Mitra Sejati', 'address' => 'Jl. Pandanaran No. 12, Semarang', 'phone' => '024-5550654', 'email' => 'mitrasejati@gmail.com', 'npwp' => '05.678.901.2-567.000', 'pic_name' => 'Rudi Hermawan', 'pic_phone' => '081234567894'],
        ];

        foreach ($customers as $customer) {
            DB::table('customers')->insert([
                'name' => $customer['name'],
                'address' => $customer['address'],
                'phone' => $customer['phone'],
                'email' => $customer['email'],
                'npwp' => $customer['npwp'],
                'pic_name' => $customer['pic_name'],
                'pic_phone' => $customer['pic_phone'],
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }
    }

    private function seedVendors(): void
    {
        $vendors = [
            ['company' => 'PT Logistik Indonesia', 'address' => 'Jl. Gatot Subroto No. 100, Jakarta', 'city' => 'Jakarta', 'pic' => 'Budi Santoso', 'title_pic' => 'Manager', 'phone' => '021-5550111', 'moda' => 'Truck', 'fleet' => 'B 1234 ABC', 'area_service_coverage' => 'Jakarta, Bandung, Surabaya'],
            ['company' => 'CV Transport Mandiri', 'address' => 'Jl. Asia Afrika No. 200, Bandung', 'city' => 'Bandung', 'pic' => 'Siti Rahayu', 'title_pic' => 'Owner', 'phone' => '022-5550222', 'moda' => 'Pickup', 'fleet' => 'B 5678 DEF', 'area_service_coverage' => 'Bandung, Jakarta, Semarang'],
            ['company' => 'UD Jasa Kirim', 'address' => 'Jl. Basuki Rahmat No. 300, Surabaya', 'city' => 'Surabaya', 'pic' => 'Ahmad Hidayat', 'title_pic' => 'Manager', 'phone' => '031-5550333', 'moda' => 'Container', 'fleet' => 'B 9012 GHI', 'area_service_coverage' => 'Surabaya, Malang, Semarang'],
            ['company' => 'PT Cargo Express', 'address' => 'Jl. Gatot Subroto No. 400, Medan', 'city' => 'Medan', 'pic' => 'Dewi Sartika', 'title_pic' => 'Director', 'phone' => '061-5550444', 'moda' => 'Truck', 'fleet' => 'B 3456 JKL', 'area_service_coverage' => 'Medan, Pekanbaru, Padang'],
            ['company' => 'CV Fast Delivery', 'address' => 'Jl. Pandanaran No. 500, Semarang', 'city' => 'Semarang', 'pic' => 'Rudi Hermawan', 'title_pic' => 'Manager', 'phone' => '024-5550555', 'moda' => 'Pickup', 'fleet' => 'B 7890 MNO', 'area_service_coverage' => 'Semarang, Solo, Yogyakarta'],
        ];

        foreach ($vendors as $vendor) {
            DB::table('vendors')->insert([
                'company' => $vendor['company'],
                'address' => $vendor['address'],
                'city' => $vendor['city'],
                'pic' => $vendor['pic'],
                'title_pic' => $vendor['title_pic'],
                'phone' => $vendor['phone'],
                'moda' => $vendor['moda'],
                'fleet' => $vendor['fleet'],
                'area_service_coverage' => $vendor['area_service_coverage'],
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }
    }

    private function seedFleets(): void
    {
        $fleets = [
            ['plate_number' => 'B 1234 ABC', 'fleet_type_id' => 1, 'description' => 'Heavy duty truck for large cargo'],
            ['plate_number' => 'B 5678 DEF', 'fleet_type_id' => 1, 'description' => 'Heavy duty truck for large cargo'],
            ['plate_number' => 'B 9012 GHI', 'fleet_type_id' => 2, 'description' => 'Light pickup truck for small cargo'],
            ['plate_number' => 'B 3456 JKL', 'fleet_type_id' => 2, 'description' => 'Light pickup truck for small cargo'],
            ['plate_number' => 'B 7890 MNO', 'fleet_type_id' => 3, 'description' => 'Container truck for shipping containers'],
        ];

        foreach ($fleets as $fleet) {
            DB::table('fleets')->insert([
                'plate_number' => $fleet['plate_number'],
                'fleet_type_id' => $fleet['fleet_type_id'],
                'description' => $fleet['description'],
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }
    }

    private function seedDrivers(): void
    {
        $drivers = [
            ['name' => 'Ahmad Supriadi', 'phone' => '081234567890', 'email' => 'ahmad@driver.com', 'address' => 'Jl. Sudirman No. 1, Jakarta'],
            ['name' => 'Budi Santoso', 'phone' => '081234567891', 'email' => 'budi@driver.com', 'address' => 'Jl. Asia Afrika No. 2, Bandung'],
            ['name' => 'Candra Wijaya', 'phone' => '081234567892', 'email' => 'candra@driver.com', 'address' => 'Jl. Basuki Rahmat No. 3, Surabaya'],
            ['name' => 'Dedi Kurniawan', 'phone' => '081234567893', 'email' => 'dedi@driver.com', 'address' => 'Jl. Gatot Subroto No. 4, Medan'],
            ['name' => 'Eko Prasetyo', 'phone' => '081234567894', 'email' => 'eko@driver.com', 'address' => 'Jl. Pandanaran No. 5, Semarang'],
        ];

        foreach ($drivers as $driver) {
            DB::table('drivers')->insert([
                'name' => $driver['name'],
                'phone' => $driver['phone'],
                'email' => $driver['email'],
                'address' => $driver['address'],
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }
    }

    private function seedExpeditions(): void
    {
        // Create expeditions for the last 12 months
        for ($i = 0; $i < 50; $i++) { // Reduced to 50 for simplicity
            $date = Carbon::now()->subDays(rand(1, 365));
            $eta = $date->copy()->addDays(rand(1, 7));
            
            $expeditionId = DB::table('expeditions')->insertGetId([
                'order_number' => 'EXP-' . $date->format('Y') . '-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT) . '-' . time(),
                'input_date' => $date->format('Y-m-d'),
                'etd' => $date->format('Y-m-d'),
                'origin' => 'Jakarta',
                'destination' => 'Surabaya',
                'distance' => rand(500, 1000),
                'description' => 'Sample expedition for dashboard',
                'industry_sector_id' => 1, // We need to create this first
                'route_id' => rand(1, 5),
                'detail_route' => 'Jakarta - Surabaya via toll road',
                'expedition_type' => rand(0, 1) ? 'vendor' : 'fleet',
                'vendor_id' => rand(1, 5),
                'fleet_id' => rand(1, 5),
                'driver_id' => rand(1, 5),
                'customer_id' => rand(1, 5),
                'consignee_id' => 1, // We need to create this first
                'eta' => $eta->format('Y-m-d'),
                'user_id' => 1,
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            // Create expedition cost fleet
            $salesAmount = rand(5000000, 50000000);
            $totalCost = $salesAmount * (rand(60, 85) / 100); // 60-85% of sales amount
            
            DB::table('expedition_cost_fleets')->insert([
                'expedition_id' => $expeditionId,
                'sales_amount' => $salesAmount,
                'transportation_cost' => $totalCost * 0.35,
                'fuel_cost' => $totalCost * 0.25,
                'tolling_cost' => $totalCost * 0.10,
                'port_cost' => $totalCost * 0.05,
                'driver_cost' => $totalCost * 0.12,
                'insurance_cost' => $totalCost * 0.08,
                'other_cost' => $totalCost * 0.05,
                'total_cost' => $totalCost,
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            // Create expedition cost vendor
            DB::table('expedition_cost_vendors')->insert([
                'expedition_id' => $expeditionId,
                'sales_amount' => $salesAmount,
                'vendor_cost' => rand(1000000, 5000000),
                'total_cost' => rand(1000000, 5000000),
                'created_at' => $date,
                'updated_at' => $date,
            ]);
        }
    }
}
