<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Customer;
use App\Models\Vendor;
use App\Models\Fleet;
use App\Models\Route;
use App\Models\IndustrySector;
use App\Models\Consignee;
use App\Models\Expedition;
use App\Models\ExpeditionCostVendor;
use App\Models\ExpeditionCostFleet;
use App\Models\FleetType;
use Carbon\Carbon;

class AnalyticsTestDataSeeder extends Seeder
{
    public function run(): void
    {
        // Check if data already exists
        if (Expedition::where('status', 'completed')->count() > 0) {
            $this->command->info('Analytics test data already exists. Skipping...');
            return;
        }

        // Create or get existing master data
        $customer = Customer::firstOrCreate(
            ['name' => 'Test Customer Analytics'],
            [
                'name' => 'Test Customer Analytics',
                'email' => 'analytics@test.com',
                'phone' => '081234567890',
                'address' => 'Test Address for Analytics'
            ]
        );

        $vendor = Vendor::firstOrCreate(
            ['company' => 'Test Vendor Analytics'],
            [
                'company' => 'Test Vendor Analytics',
                'contact_person' => 'Test Contact',
                'phone' => '081234567891',
                'email' => 'vendor@test.com',
                'address' => 'Test Vendor Address'
            ]
        );

        $fleetType = FleetType::firstOrCreate(
            ['name' => 'Truck Analytics'],
            [
                'name' => 'Truck Analytics',
                'description' => 'Test fleet type for analytics'
            ]
        );

        $fleet = Fleet::firstOrCreate(
            ['plate_number' => 'B-1234-AN'],
            [
                'plate_number' => 'B-1234-AN',
                'fleet_type_id' => $fleetType->id,
                'capacity' => 1000,
                'status' => 'active'
            ]
        );

        $route = Route::firstOrCreate(
            ['origin' => 'Jakarta Analytics', 'destination' => 'Bandung Analytics'],
            [
                'origin' => 'Jakarta Analytics',
                'destination' => 'Bandung Analytics',
                'distance' => 150,
                'estimated_time' => 3
            ]
        );

        $industrySector = IndustrySector::firstOrCreate(
            ['name' => 'Logistics Analytics'],
            [
                'name' => 'Logistics Analytics',
                'description' => 'Test industry sector for analytics'
            ]
        );

        $consignee = Consignee::firstOrCreate(
            ['name' => 'Test Consignee Analytics'],
            [
                'name' => 'Test Consignee Analytics',
                'phone' => '081234567892',
                'address' => 'Test Consignee Address'
            ]
        );

        // Create completed expeditions with unique order numbers
        $expeditions = [
            [
                'order_number' => 'EXP-ANALYTICS-001-2025',
                'etd' => Carbon::now()->subMonth()->startOfMonth(),
                'eta' => Carbon::now()->subMonth()->startOfMonth()->addDays(2),
                'expedition_type' => 'vendor',
                'vendor_id' => $vendor->id,
                'customer_id' => $customer->id,
                'route_id' => $route->id,
                'industry_sector_id' => $industrySector->id,
                'consignee_id' => $consignee->id,
                'status' => 'completed'
            ],
            [
                'order_number' => 'EXP-ANALYTICS-002-2025',
                'etd' => Carbon::now()->subMonth()->startOfMonth()->addDays(5),
                'eta' => Carbon::now()->subMonth()->startOfMonth()->addDays(7),
                'expedition_type' => 'fleet',
                'fleet_id' => $fleet->id,
                'customer_id' => $customer->id,
                'route_id' => $route->id,
                'industry_sector_id' => $industrySector->id,
                'consignee_id' => $consignee->id,
                'status' => 'completed'
            ],
            [
                'order_number' => 'EXP-ANALYTICS-003-2025',
                'etd' => Carbon::now()->startOfMonth(),
                'eta' => Carbon::now()->startOfMonth()->addDays(1),
                'expedition_type' => 'vendor',
                'vendor_id' => $vendor->id,
                'customer_id' => $customer->id,
                'route_id' => $route->id,
                'industry_sector_id' => $industrySector->id,
                'consignee_id' => $consignee->id,
                'status' => 'completed'
            ],
            [
                'order_number' => 'EXP-ANALYTICS-004-2025',
                'etd' => Carbon::now()->startOfMonth()->addDays(3),
                'eta' => Carbon::now()->startOfMonth()->addDays(5),
                'expedition_type' => 'fleet',
                'fleet_id' => $fleet->id,
                'customer_id' => $customer->id,
                'route_id' => $route->id,
                'industry_sector_id' => $industrySector->id,
                'consignee_id' => $consignee->id,
                'status' => 'completed'
            ],
            [
                'order_number' => 'EXP-ANALYTICS-005-2025',
                'etd' => Carbon::now()->startOfMonth()->addDays(7),
                'eta' => Carbon::now()->startOfMonth()->addDays(9),
                'expedition_type' => 'vendor',
                'vendor_id' => $vendor->id,
                'customer_id' => $customer->id,
                'route_id' => $route->id,
                'industry_sector_id' => $industrySector->id,
                'consignee_id' => $consignee->id,
                'status' => 'completed'
            ]
        ];

        foreach ($expeditions as $expeditionData) {
            $expedition = Expedition::create($expeditionData);

            if ($expedition->expedition_type === 'vendor') {
                ExpeditionCostVendor::create([
                    'expedition_id' => $expedition->id,
                    'sales_amount' => rand(5000000, 15000000), // 5M - 15M IDR
                    'total_cost' => rand(4000000, 12000000),   // 4M - 12M IDR
                    'profit' => 0 // Will be calculated
                ]);
            } else {
                ExpeditionCostFleet::create([
                    'expedition_id' => $expedition->id,
                    'sales_amount' => rand(3000000, 10000000), // 3M - 10M IDR
                    'total_cost' => rand(2500000, 8000000),    // 2.5M - 8M IDR
                    'profit' => 0 // Will be calculated
                ]);
            }
        }

        $this->command->info('Analytics test data created successfully!');
    }
}
