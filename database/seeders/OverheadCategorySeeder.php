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
            ['name' => 'BBM', 'color' => '#2563EB', 'default_expense_type' => 'cogs', 'is_active' => true],
            ['name' => 'Sewa Kendaraan', 'color' => '#7C3AED', 'default_expense_type' => 'cogs', 'is_active' => true],
            ['name' => 'Perbaikan & Sparepart', 'color' => '#EA580C', 'default_expense_type' => 'cogs', 'is_active' => true],
            ['name' => 'Biaya Makan', 'color' => '#16A34A', 'default_expense_type' => 'opex', 'is_active' => true],
            ['name' => 'Tol & Parkir', 'color' => '#DB2777', 'default_expense_type' => 'cogs', 'is_active' => true],
            ['name' => 'Administrasi', 'color' => '#475569', 'default_expense_type' => 'opex', 'is_active' => true],
        ];

        foreach ($categories as $category) {
            OverheadCategory::create($category);
        }
    }
}
