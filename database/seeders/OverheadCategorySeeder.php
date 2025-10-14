<?php

namespace Database\Seeders;

use App\Models\OverheadCategory;
use Illuminate\Database\Seeder;

class OverheadCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Office Supplies',
                'description' => 'Stationery, paper, pens, and other office materials',
            ],
            [
                'name' => 'Utilities',
                'description' => 'Electricity, water, internet, and phone bills',
            ],
            [
                'name' => 'Rent & Facilities',
                'description' => 'Office rent, warehouse rent, and facility maintenance',
            ],
            [
                'name' => 'Marketing & Advertising',
                'description' => 'Promotional materials, advertising costs, and marketing campaigns',
            ],
            [
                'name' => 'Professional Services',
                'description' => 'Legal fees, accounting services, consulting fees',
            ],
            [
                'name' => 'Insurance',
                'description' => 'Business insurance, vehicle insurance, and other coverage',
            ],
            [
                'name' => 'Maintenance & Repairs',
                'description' => 'Equipment maintenance, vehicle repairs, and facility upkeep',
            ],
            [
                'name' => 'Training & Development',
                'description' => 'Employee training, courses, and professional development',
            ],
            [
                'name' => 'Travel & Transportation',
                'description' => 'Business travel, fuel, and transportation costs',
            ],
            [
                'name' => 'Technology & Software',
                'description' => 'Software licenses, IT equipment, and technology services',
            ],
        ];

        foreach ($categories as $category) {
            OverheadCategory::create($category);
        }
    }
}
