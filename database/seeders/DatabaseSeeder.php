<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Use comprehensive transportation seeder
        $this->call([
            UserSeeder::class,
            IndustrySectorSeeder::class,
            // VendorSeeder::class,
            FleetTypeSeeder::class,
            DriverSeeder::class,
            FleetSeeder::class,
            // CustomerSeeder::class,
            // ConsigneeSeeder::class,
            // TerminologySeeder::class,
            // NewsSeeder::class,
            // ExperienceSeeder::class,
            // OrderSeeder::class,
            // OverheadCategorySeeder::class,
            // OverheadSeeder::class,
            // PositionSeeder::class,
            // EmployeeSeeder::class,
            // PayrollSeeder::class,
            // OperationalYearlySeeder::class,
        ]);

    }
}
//
