<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderCost;
use App\Models\OrderCostDetail;
use App\Models\OrderAttachment;
use App\Models\OrderChargeCanceled;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create sample orders
        for ($i = 0; $i < 20; $i++) {
            $date = Carbon::now()->subDays(rand(1, 90));
            $etd = $date->copy()->addDays(rand(1, 3));
            $eta = $etd->copy()->addDays(rand(1, 7));
            
            $order = Order::create([
                'order_number' => 'ORD-' . $date->format('Y') . '-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'customer_id' => rand(1, 10),
                'consignee_id' => rand(1, 5),
                'industry_sector_id' => rand(1, 10),
                'industry_sector_notes' => 'Sample industry sector notes',
                'route_type' => collect(['one_way', 'round_trip', 'daily'])->random(),
                'route_notes' => 'Via toll road',
                'load' => collect(['general_cargo', 'container', 'bulk', 'liquid', 'hazardous', 'oversized', 'fragile', 'perishable', 'other'])->random(),
                'load_notes' => 'Sample load notes for testing',
                'status' => 'delivered',
                'payment_status' => 'pending',
                'sales_amount' => rand(1000000, 10000000), // Random sales amount between 1M - 10M
                'etd' => $etd,
                'eta' => $eta,
                'origin' => collect(['Jakarta', 'Surabaya', 'Bandung', 'Medan', 'Semarang', 'Makassar', 'Palembang', 'Denpasar'])->random(),
                'destination' => collect(['Jakarta', 'Surabaya', 'Bandung', 'Medan', 'Semarang', 'Makassar', 'Palembang', 'Denpasar'])->random(),
                'distance' => rand(100, 1000),
                'description' => 'Sample order description for testing',
                'created_by' => rand(1, 4),
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            // Create order costs
            $costType = collect(['vendor', 'fleet'])->random();
            $orderCost = OrderCost::create([
                'order_id' => $order->id,
                'moda' => collect(['LAND', 'SEA', 'AIR'])->random(),
                'type_unit' => collect(['kg', 'ton', '20ft', '40ft', 'unit'])->random(),
                'type' => $costType,
                'vendor_id' => $costType === 'vendor' ? rand(1, 5) : null,
                'fleet_id' => $costType === 'fleet' ? rand(1, 5) : null,
                'driver_id' => $costType === 'fleet' ? rand(1, 5) : null,
                'description' => 'Sample order cost description',
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            // Create order cost details
            $costDetails = [
                ['name' => 'Transportation Cost', 'amount' => rand(100000, 500000)],
                ['name' => 'Fuel Cost', 'amount' => rand(50000, 200000)],
                ['name' => 'Toll Cost', 'amount' => rand(10000, 50000)],
                ['name' => 'Driver Cost', 'amount' => rand(75000, 150000)],
            ];

            foreach ($costDetails as $detail) {
                OrderCostDetail::create([
                    'order_cost_id' => $orderCost->id,
                    'name' => $detail['name'],
                    'amount' => $detail['amount'],
                    'description' => 'Sample cost detail',
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
            }

            // Create order attachments (for some orders)
            if (rand(0, 1)) {
                OrderAttachment::create([
                    'order_id' => $order->id,
                    'file' => 'orders/documents/sample-document-' . $order->id . '.pdf',
                    'original_name' => 'Sample Document.pdf',
                    'type' => 'document',
                    'sort_order' => 0,
                    'description' => 'Sample order document',
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
            }

            // Create order charge canceled (for some orders)
            if (rand(0, 1) && $order->status === 'cancelled') {
                OrderChargeCanceled::create([
                    'order_id' => $order->id,
                    'name' => 'Cancellation Fee',
                    'description' => 'Fee for order cancellation',
                    'amount' => rand(50000, 200000),
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
            }
        }
    }
}
