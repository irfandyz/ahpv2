<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Expedition;
use App\Models\ExpeditionCostVendor;
use App\Models\ExpeditionCostFleet;
use App\Models\ExpeditionGood;
use App\Models\ExpeditionGoodDetail;
use App\Models\Customer;
use App\Models\Vendor;
use App\Models\Fleet;
use App\Models\Route;
use App\Models\IndustrySector;
use App\Models\Consignee;
use App\Models\Driver;
use Carbon\Carbon;

class ExpeditionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if data already exists
        if (Expedition::count() > 0) {
            $this->command->info('Expedition data already exists. Skipping seeder.');
            return;
        }

        // Get existing master data IDs
        $customerIds = Customer::pluck('id')->toArray();
        $vendorIds = Vendor::pluck('id')->toArray();
        $fleetIds = Fleet::pluck('id')->toArray();
        $routeIds = Route::pluck('id')->toArray();
        $industrySectorIds = IndustrySector::pluck('id')->toArray();
        $consigneeIds = Consignee::pluck('id')->toArray();
        $driverIds = Driver::pluck('id')->toArray();

        // Ensure we have master data
        if (empty($customerIds) || empty($vendorIds) || empty($fleetIds)) {
            $this->command->error('Required master data not found. Please run other seeders first.');
            return;
        }

        $this->command->info('Creating expedition data from January 2024 to September 2025...');

        // Generate expeditions for each month from Jan 2024 to Sep 2025
        $startDate = Carbon::create(2024, 1, 1);
        $endDate = Carbon::create(2025, 9, 30);
        $currentDate = $startDate->copy();

        $expeditionCount = 0;
        $orderNumberCounter = 1001;

        while ($currentDate <= $endDate) {
            // Generate 3-8 expeditions per month for more realistic distribution
            $expeditionsPerMonth = rand(3, 8);
            
            for ($i = 0; $i < $expeditionsPerMonth; $i++) {
                // Random date within the month
                $expeditionDate = $currentDate->copy()->addDays(rand(0, $currentDate->daysInMonth - 1));
                $etd = $expeditionDate->copy();
                $eta = $expeditionDate->copy()->addDays(rand(1, 7));
                $year = [2024, 2025][rand(0, 1)];
                // Create expedition
                $expedition = Expedition::create([
                    'order_number' => 'EXP-' . $orderNumberCounter++,
                    'input_date' => $expeditionDate->format('Y-m-d').'-'.$year,
                    'etd' => $etd->format('Y-m-d').'-'.$year,
                    'eta' => $eta->format('Y-m-d').'-'.$year,
                    'origin' => $this->getRandomCity(),
                    'destination' => $this->getRandomCity(),
                    'distance' => rand(50, 1000),
                    'description' => $this->getRandomDescription(),
                    'industry_sector_id' => $industrySectorIds[array_rand($industrySectorIds)],
                    'route_id' => $routeIds[array_rand($routeIds)] ?? 1,
                    'detail_route' => $this->getRandomRoute(),
                    'expedition_type' => rand(0, 1) ? 'vendor' : 'fleet',
                    'vendor_id' => $vendorIds[array_rand($vendorIds)],
                    'fleet_id' => $fleetIds[array_rand($fleetIds)],
                    'driver_id' => $driverIds[array_rand($driverIds)] ?? 1,
                    'customer_id' => $customerIds[array_rand($customerIds)],
                    'consignee_id' => $consigneeIds[array_rand($consigneeIds)] ?? 1,
                    'status' => 'completed',
                    'created_at' => $expeditionDate,
                    'updated_at' => $expeditionDate,
                ]);

                // Create expedition goods
                $this->createExpeditionGoods($expedition);

                // Create cost records
                $this->createCostRecords($expedition);

                $expeditionCount++;
            }

            // Move to next month
            $currentDate->addMonth();
        }

        $this->command->info("Successfully created {$expeditionCount} expeditions with complete data.");
    }

    private function createExpeditionGoods($expedition)
    {
        // Create 1-3 goods per expedition
        $goodsCount = rand(1, 3);
        
        for ($i = 0; $i < $goodsCount; $i++) {
            $good = ExpeditionGood::create([
                'expedition_id' => $expedition->id,
                'good_description' => $this->getRandomGoodDescription(),
                'remark_dispatch' => $this->getRandomRemark(),
                'remark_receive' => $this->getRandomRemark(),
                'date_dispatch' => $expedition->etd,
                'date_receive' => $expedition->eta,
                'total_goods' => rand(1, 100) . ' ' . $this->getRandomUnit(),
                'gross_weight' => rand(100, 5000), // 100 to 5000 kg
                'dimension_total' => rand(100, 1000), // 100 to 1000 cm³
                'packaging' => $this->getRandomPackaging(),
                'special_instruction' => $this->getRandomSpecialInstruction(),
                'ratio_cost' => rand(10, 50), // 10% to 50%
                'created_at' => $expedition->created_at,
                'updated_at' => $expedition->created_at,
            ]);

            // Create good details
            $this->createGoodDetails($good);
        }
    }

    private function createGoodDetails($good)
    {
        // Create 1-2 details per good
        $detailsCount = rand(1, 2);
        
        for ($i = 0; $i < $detailsCount; $i++) {
            ExpeditionGoodDetail::create([
                'expedition_good_id' => $good->id,
                'name' => $this->getRandomGoodName(),
                'quantity' => (string)rand(1, 50),
                'unit' => $this->getRandomUnit(),
                'length' => rand(10, 200), // 10 to 200 cm
                'width' => rand(10, 200),  // 10 to 200 cm
                'height' => rand(10, 200), // 10 to 200 cm
                'remark' => $this->getRandomRemark(),
                'total_volume' => rand(1000, 8000000), // 1000 to 8M cm³
                'type' => rand(0, 1) ? 'quantity' : 'volume',
                'created_at' => $good->created_at,
                'updated_at' => $good->created_at,
            ]);
        }
    }

    private function createCostRecords($expedition)
    {
        // Generate realistic sales and cost amounts
        $baseAmount = rand(500000, 5000000); // 500K to 5M IDR
        $salesAmount = $baseAmount + rand(100000, 1000000); // Sales > Cost
        
        if ($expedition->expedition_type === 'vendor') {
            // Create vendor cost record
            ExpeditionCostVendor::create([
                'expedition_id' => $expedition->id,
                'sales_amount' => $salesAmount,
                'tax_percentage' => rand(10, 15), // 10-15%
                'vendor_cost' => $baseAmount * rand(60, 90) / 100, // 60-90% of base
                'deposit_cost' => rand(0, 500000),
                'deposit_date' => $expedition->etd,
                'other_cost' => rand(0, 200000),
                'description' => 'Vendor transportation cost for ' . $expedition->order_number,
                'total_cost' => $baseAmount,
                'created_at' => $expedition->created_at,
                'updated_at' => $expedition->created_at,
            ]);
        } else {
            // Create fleet cost record
            ExpeditionCostFleet::create([
                'expedition_id' => $expedition->id,
                'sales_amount' => $salesAmount,
                'tax_percentage' => rand(10, 15), // 10-15%
                'deposit_cost' => rand(0, 500000),
                'deposit_date' => $expedition->etd,
                'transportation_cost' => $baseAmount * rand(40, 70) / 100, // 40-70% of base
                'fuel_cost' => $baseAmount * rand(15, 30) / 100, // 15-30% of base
                'tolling_cost' => rand(50000, 200000),
                'port_cost' => rand(0, 300000),
                'insurance_cost' => rand(50000, 150000),
                'driver_cost' => rand(100000, 300000),
                'other_cost' => rand(0, 200000),
                'description' => 'Fleet operational cost for ' . $expedition->order_number,
                'total_cost' => $baseAmount,
                'created_at' => $expedition->created_at,
                'updated_at' => $expedition->created_at,
            ]);
        }
    }

    private function getRandomCity()
    {
        $cities = [
            'Jakarta', 'Surabaya', 'Bandung', 'Medan', 'Semarang',
            'Palembang', 'Makassar', 'Tangerang', 'Depok', 'Bekasi',
            'Bogor', 'Malang', 'Yogyakarta', 'Denpasar', 'Manado',
            'Balikpapan', 'Samarinda', 'Pontianak', 'Banjarmasin', 'Padang'
        ];
        return $cities[array_rand($cities)];
    }

    private function getRandomDescription()
    {
        $descriptions = [
            'Delivery to customer warehouse',
            'Special handling required',
            'Time-sensitive delivery',
            'Multiple stops delivery',
            'Heavy equipment transport',
            'Fragile items - handle with care',
            'Express delivery service',
            'Standard delivery service',
            'Weekend delivery requested',
            'Early morning delivery',
            'After hours delivery',
            'Temperature controlled transport',
            'Security escort required',
            'Custom clearance needed',
            'Documentation attached',
        ];

        return $descriptions[array_rand($descriptions)];
    }

    private function getRandomRoute()
    {
        $routes = [
            'Jakarta - Surabaya via toll road',
            'Bandung - Semarang via Cipali',
            'Medan - Palembang via ferry',
            'Makassar - Balikpapan via sea',
            'Yogyakarta - Solo via highway',
            'Denpasar - Surabaya via ferry',
            'Manado - Balikpapan via air',
            'Pontianak - Banjarmasin via river',
            'Padang - Medan via mountain road',
            'Tangerang - Bekasi via outer ring road'
        ];
        return $routes[array_rand($routes)];
    }

    private function getRandomGoodDescription()
    {
        $descriptions = [
            'Industrial Machinery Parts',
            'Electronics Components',
            'Construction Materials',
            'Automotive Spare Parts',
            'Textile Products',
            'Chemical Products',
            'Food & Beverage Items',
            'Pharmaceutical Products',
            'Agricultural Products',
            'Metal Products',
            'Plastic Products',
            'Paper Products',
            'Glass Products',
            'Rubber Products',
            'Wood Products',
        ];

        return $descriptions[array_rand($descriptions)];
    }

    private function getRandomRemark()
    {
        $remarks = [
            'Goods in good condition',
            'Minor damage noted',
            'All items accounted for',
            'Special handling applied',
            'Quality check completed',
            'Packaging intact',
            'Temperature maintained',
            'Security seal verified',
            'Documentation complete',
            'Ready for delivery',
        ];

        return $remarks[array_rand($remarks)];
    }

    private function getRandomUnit()
    {
        $units = ['PCS', 'KG', 'TON', 'M3', 'BOX', 'PALLET', 'ROLL', 'SET', 'PAIR', 'UNIT'];
        return $units[array_rand($units)];
    }

    private function getRandomPackaging()
    {
        $packaging = [
            'Wooden crate',
            'Cardboard box',
            'Plastic container',
            'Metal container',
            'Fabric bag',
            'Paper bag',
            'Glass container',
            'Bubble wrap',
            'Foam padding',
            'Vacuum sealed'
        ];
        return $packaging[array_rand($packaging)];
    }

    private function getRandomSpecialInstruction()
    {
        $instructions = [
            'Keep dry',
            'Handle with care',
            'Do not stack',
            'Temperature sensitive',
            'Fragile items',
            'Heavy equipment',
            'Keep upright',
            'Avoid direct sunlight',
            'Ventilation required',
            'Security seal intact'
        ];
        return $instructions[array_rand($instructions)];
    }

    private function getRandomGoodName()
    {
        $names = [
            'Steel Plates',
            'Electronic Circuits',
            'Concrete Blocks',
            'Engine Parts',
            'Cotton Fabric',
            'Chemical Solutions',
            'Grain Products',
            'Medical Supplies',
            'Fertilizer',
            'Aluminum Sheets',
            'PVC Pipes',
            'Paper Rolls',
            'Glass Panels',
            'Rubber Mats',
            'Timber Logs'
        ];
        return $names[array_rand($names)];
    }

    private function getRandomGoodType()
    {
        $types = ['raw_material', 'finished_goods', 'semi_finished', 'packaging', 'spare_parts'];
        return $types[array_rand($types)];
    }
}
