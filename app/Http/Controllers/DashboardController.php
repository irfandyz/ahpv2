<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Vendor;
use App\Models\Fleet;
use App\Models\Driver;
use App\Models\IndustrySector;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the dashboard with basic statistics.
     */
    public function index(Request $request): Response
    {
        try {
            // Get basic statistics
            $stats = [
                'total_customers' => Customer::count(),
                'total_vendors' => Vendor::count(),
                'total_fleets' => Fleet::count(),
                'total_drivers' => Driver::count(),
                'total_industry_sectors' => IndustrySector::count(),
                'total_orders' => Order::count(),
            ];

            // Get recent orders
            $recentOrders = Order::with(['customer', 'industrySector', 'createdBy'])
                ->latest()
                ->take(5)
                ->get();

            return Inertia::render('Dashboard', [
                'stats' => $stats,
                'recentOrders' => $recentOrders,
            ]);
        } catch (\Exception $e) {
            \Log::error('Dashboard error: ' . $e->getMessage());
            
            return Inertia::render('Dashboard', [
                'stats' => [
                    'total_customers' => 0,
                    'total_vendors' => 0,
                    'total_fleets' => 0,
                    'total_drivers' => 0,
                    'total_industry_sectors' => 0,
                    'total_orders' => 0,
                ],
                'recentOrders' => [],
                'error' => 'Unable to load dashboard data'
            ]);
        }
    }

    /**
     * Test route for year filtering (simplified)
     */
    public function testYearFilter(Request $request)
    {
        return response()->json([
            'message' => 'Year filter test - simplified dashboard',
            'current_year' => now()->year,
            'requested_year' => $request->input('year', now()->year)
        ]);
    }
}