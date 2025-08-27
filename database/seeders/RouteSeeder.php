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
            ['moda' => 'LAND', 'ratio_cost' => 4000],
            ['moda' => 'SEA', 'ratio_cost' => 6000],
            ['moda' => 'AIR', 'ratio_cost' => 1000000],
            ['moda' => 'IMPORT SEA', 'ratio_cost' => 6000],
            ['moda' => 'IMPORT AIR', 'ratio_cost' => 1000000],
            ['moda' => 'EXPORT SEA', 'ratio_cost' => 6000],
            ['moda' => 'EXPORT AIR', 'ratio_cost' => 1000000],
            ['moda' => 'WAREHOUSE / STORAGE', 'ratio_cost' => 800],
        ];

        foreach ($transportRoutes as $route) {
            $data = ['PP', 'One Way', 'Daily'];
            foreach ($data as $item) {
            Route::create([
                'code' => strtoupper(str_replace(' ', '_', $route['moda'])),
                'moda' => $route['moda'],
                'name' => $item,
                'description' => 'Transportation route for ' . strtolower($route['moda']),
                'ratio_cost' => $route['ratio_cost'],
                ]);
            }
        }
    }
}
