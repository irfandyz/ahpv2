<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DriverController extends Controller
{
    /**
     * Display a listing of drivers.
     */
    public function index(Request $request): Response
    {
        $drivers = Driver::orderBy('name')->get();

        return Inertia::render('MasterData/Drivers/Index', [
            'drivers' => $drivers,
        ]);
    }

    /**
     * Show the form for creating a new driver.
     */
    public function create(): Response
    {
        return Inertia::render('MasterData/Drivers/Create');
    }

    /**
     * Store a newly created driver.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
        ]);

        Driver::create($validated);

        return redirect()->route('drivers.index')
            ->with('success', 'Driver created successfully!');
    }

    /**
     * Display the specified driver.
     */
    public function show(Driver $driver): Response
    {
        // Load driver with orders and related data
        $driver->load([
            'orders' => function ($query) use ($driver) {
                $query->with([
                    'customer:id,name',
                    'consignee:id,company',
                    'industrySector:id,name',
                    'orderCosts' => function ($costQuery) use ($driver) {
                        $costQuery->where('driver_id', $driver->id)
                                  ->with('orderCostDetails');
                    }
                ])->orderBy('created_at', 'desc');
            }
        ]);

        // Calculate analytics data
        $analytics = $this->calculateDriverAnalytics($driver);

        return Inertia::render('MasterData/Drivers/Show', [
            'driver' => $driver,
            'analytics' => $analytics,
        ]);
    }

    /**
     * Show the form for editing the specified driver.
     */
    public function edit(Driver $driver): Response
    {
        return Inertia::render('MasterData/Drivers/Edit', [
            'driver' => $driver,
        ]);
    }

    /**
     * Update the specified driver.
     */
    public function update(Request $request, Driver $driver)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
        ]);

        $driver->update($validated);

        return redirect()->route('drivers.index')
            ->with('success', 'Driver updated successfully!');
    }

    /**
     * Remove the specified driver.
     */
    public function destroy(Driver $driver)
    {
        $driver->delete();

        return redirect()->route('drivers.index')
            ->with('success', 'Driver deleted successfully!');
    }

    /**
     * Calculate driver analytics
     */
    private function calculateDriverAnalytics(Driver $driver): array
    {
        $orders = $driver->orders;
        
        $completedOrders = $orders->where('status', 'delivered');
        $otherOrders = $orders->whereNotIn('status', ['delivered']);
        
        $completedSales = $completedOrders->sum('sales_amount');
        $completedCosts = $completedOrders->sum(function ($order) use ($driver) {
            return $order->orderCosts->where('driver_id', $driver->id)->sum(function ($cost) {
                return $cost->orderCostDetails->sum('amount');
            });
        });
        
        $otherSales = $otherOrders->sum('sales_amount');
        $otherCosts = $otherOrders->sum(function ($order) use ($driver) {
            return $order->orderCosts->where('driver_id', $driver->id)->sum(function ($cost) {
                return $cost->orderCostDetails->sum('amount');
            });
        });
        
        $totalSales = $completedSales + $otherSales;
        $totalCosts = $completedCosts + $otherCosts;
        
        return [
            'completed' => [
                'count' => $completedOrders->count(),
                'sales' => $completedSales,
                'costs' => $completedCosts,
                'profit' => $completedSales - $completedCosts,
                'profit_margin' => $completedSales > 0 ? (($completedSales - $completedCosts) / $completedSales) * 100 : 0,
            ],
            'other' => [
                'count' => $otherOrders->count(),
                'sales' => $otherSales,
                'costs' => $otherCosts,
                'profit' => $otherSales - $otherCosts,
                'profit_margin' => $otherSales > 0 ? (($otherSales - $otherCosts) / $otherSales) * 100 : 0,
            ],
            'total' => [
                'count' => $orders->count(),
                'sales' => $totalSales,
                'costs' => $totalCosts,
                'profit' => $totalSales - $totalCosts,
                'profit_margin' => $totalSales > 0 ? (($totalSales - $totalCosts) / $totalSales) * 100 : 0,
            ],
        ];
    }
}