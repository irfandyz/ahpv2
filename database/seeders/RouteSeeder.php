<?php

namespace Database\Seeders;

use App\Models\Route;
use Illuminate\Database\Seeder;

class RouteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $transportRoutes = [
            ['name' => 'LAND', 'ratio_cost' => 4000],
            ['name' => 'SEA', 'ratio_cost' => 6000],
            ['name' => 'AIR', 'ratio_cost' => 1000000],
            ['name' => 'IMPORT SEA', 'ratio_cost' => 6000],
            ['name' => 'IMPORT AIR', 'ratio_cost' => 1000000],
            ['name' => 'EXPORT SEA', 'ratio_cost' => 6000],
            ['name' => 'EXPORT AIR', 'ratio_cost' => 1000000],
            ['name' => 'WAREHOUSE / STORAGE', 'ratio_cost' => 800],
        ];

        foreach ($transportRoutes as $route) {
            Route::create([
                'code' => strtoupper(str_replace(' ', '_', $route['name'])),
                'name' => $route['name'],
                'description' => 'Transportation route for ' . strtolower($route['name']),
                'ratio_cost' => $route['ratio_cost'],
            ]);
        }
    }
}
