<?php

namespace Database\Seeders;

use App\Models\Terminology;
use Illuminate\Database\Seeder;

class TerminologySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $terminologies = [
            [
                'name' => 'CIF',
                'description' => 'Cost, Insurance, and Freight. An international shipping term (Incoterm) where the seller is responsible for the cost of goods, insurance coverage during transit, and freight charges to the destination port. The seller delivers goods on board the vessel and pays all costs necessary to bring goods to the named port of destination.',
            ],
            [
                'name' => 'FOB',
                'description' => 'Free On Board or Freight On Board. An Incoterm where the seller delivers goods on board the vessel at the named port of shipment. The seller is responsible for loading goods, export clearance, and all costs until goods are on board. The buyer assumes responsibility for freight costs, insurance, and import clearance.',
            ],
            [
                'name' => 'LCL',
                'description' => 'Less than Container Load. Refers to shipments that don\'t fill an entire shipping container. Multiple shippers\' cargo is consolidated into one container to share costs. Cost-effective for small shipments, though slower due to consolidation. Ideal for shipments under 15-20 cubic meters.',
            ],
            [
                'name' => 'FCL',
                'description' => 'Full Container Load. When you book and pay for an entire shipping container for your exclusive use, regardless of cargo volume. Provides faster transit times, better security, predictable costs, and more control over shipping schedule. Cost-effective for shipments over 15 cubic meters.',
            ],
            [
                'name' => 'ETA',
                'description' => 'Estimated Time of Arrival. The predicted date and time when a shipment, vessel, or vehicle is expected to arrive at its destination. Used for planning and coordination of logistics operations.',
            ],
            [
                'name' => 'ETD',
                'description' => 'Estimated Time of Departure. The predicted date and time when a shipment, vessel, or vehicle is expected to depart from its origin. Important for tracking and scheduling logistics operations.',
            ],
            [
                'name' => 'BOL',
                'description' => 'Bill of Lading. A legal document issued by a carrier to a shipper that details the type, quantity, and destination of goods being carried. Serves as a receipt, contract, and document of title for the shipment.',
            ],
            [
                'name' => 'POD',
                'description' => 'Proof of Delivery. Documentation that confirms goods have been delivered to the intended recipient. Usually includes signature, date, time, and condition of goods upon delivery.',
            ],
            [
                'name' => 'COG',
                'description' => 'Cost of Goods. The direct costs attributable to the production or acquisition of goods sold by a company. Includes materials, labor, and overhead costs directly related to production.',
            ],
            [
                'name' => 'DDP',
                'description' => 'Delivered Duty Paid. An Incoterm where the seller assumes all responsibility and costs for delivering goods to the buyer\'s premises, including import duties, taxes, and customs clearance.',
            ],
            [
                'name' => 'Incoterms',
                'description' => 'International Commercial Terms. Standardized trade terms published by the International Chamber of Commerce (ICC) that define the responsibilities of buyers and sellers in international trade transactions.',
            ],
            [
                'name' => 'Demurrage',
                'description' => 'A charge levied by shipping lines or terminals when containers are not picked up within the free time period. Designed to encourage prompt container pickup and prevent terminal congestion.',
            ],
            [
                'name' => 'Detention',
                'description' => 'A charge levied by shipping lines when containers are not returned within the free time period. Applies to empty containers that remain in the possession of the consignee beyond the allowed time.',
            ],
            [
                'name' => 'TEU',
                'description' => 'Twenty-foot Equivalent Unit. A standard unit of measurement for container capacity. One TEU equals one 20-foot container, while a 40-foot container equals 2 TEUs.',
            ],
            [
                'name' => 'HBL',
                'description' => 'House Bill of Lading. A document issued by a freight forwarder or NVOCC (Non-Vessel Operating Common Carrier) to the shipper. Different from the master bill of lading issued by the actual carrier.',
            ],
        ];

        foreach ($terminologies as $terminology) {
            Terminology::create($terminology);
        }
    }
}
