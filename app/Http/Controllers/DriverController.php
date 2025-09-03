<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

class DriverController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Driver::query()
            ->withCount('expeditions')
            ->orderBy('name');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $drivers = $query->paginate(15)->withQueryString();

        return Inertia::render('MasterData/Drivers/Index', [
            'drivers' => $drivers,
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('MasterData/Drivers/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
        ]);

        Driver::create($validated);

        return redirect()->route('drivers.index')
            ->with('success', 'Driver created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Driver $driver)
    {
        $driver->load(['expeditions' => function ($query) {
            $query->with(['fleetCosts', 'vendorCosts'])
                  ->latest();
        }]);

        // Calculate analytics data
        $analytics = $this->calculateDriverAnalytics($driver);

        return Inertia::render('MasterData/Drivers/Show', [
            'driver' => $driver,
            'analytics' => $analytics,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Driver $driver)
    {
        return Inertia::render('MasterData/Drivers/Edit', [
            'driver' => $driver,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Driver $driver)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
        ]);

        $driver->update($validated);

        return redirect()->route('drivers.index')
            ->with('success', 'Driver updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Driver $driver)
    {
        // Check if driver has associated expeditions
        if ($driver->expeditions()->exists()) {
            return redirect()->route('drivers.index')
                ->with('error', 'Cannot delete driver. Driver has associated expeditions.');
        }

        $driver->delete();

        return redirect()->route('drivers.index')
            ->with('success', 'Driver deleted successfully.');
    }

    /**
     * Calculate driver analytics based on expeditions
     */
    private function calculateDriverAnalytics(Driver $driver): array
    {
        $expeditions = $driver->expeditions;
        
        $completedExpeditions = $expeditions->where('status', 'completed');
        $otherExpeditions = $expeditions->where('status', '!=', 'completed');
        
        $completedSales = 0;
        $completedCosts = 0;
        $otherSales = 0;
        $otherCosts = 0;
        
        foreach ($expeditions as $expedition) {
            $salesAmount = 0;
            $totalCost = 0;
            
            // Get costs from fleet costs if this is a fleet expedition
            if ($expedition->expedition_type === 'fleet' && $expedition->fleetCosts) {
                $salesAmount = $expedition->fleetCosts->sales_amount ?? 0;
                $totalCost = $expedition->fleetCosts->total_cost ?? 0;
            }
            // Get costs from vendor costs if this is a vendor expedition
            elseif ($expedition->expedition_type === 'vendor' && $expedition->vendorCosts) {
                $salesAmount = $expedition->vendorCosts->sales_amount ?? 0;
                $totalCost = $expedition->vendorCosts->total_cost ?? 0;
            }
            
            if ($expedition->status === 'completed') {
                $completedSales += $salesAmount;
                $completedCosts += $totalCost;
            } else {
                $otherSales += $salesAmount;
                $otherCosts += $totalCost;
            }
        }
        
        return [
            'completed' => [
                'count' => $completedExpeditions->count(),
                'sales' => $completedSales,
                'costs' => $completedCosts,
                'profit' => $completedSales - $completedCosts,
                'profit_margin' => $completedSales > 0 ? (($completedSales - $completedCosts) / $completedSales) * 100 : 0,
            ],
            'other' => [
                'count' => $otherExpeditions->count(),
                'sales' => $otherSales,
                'costs' => $otherCosts,
                'profit' => $otherSales - $otherCosts,
                'profit_margin' => $otherSales > 0 ? (($otherSales - $otherCosts) / $otherSales) * 100 : 0,
            ],
            'total' => [
                'count' => $expeditions->count(),
                'sales' => $completedSales + $otherSales,
                'costs' => $completedCosts + $otherCosts,
                'profit' => ($completedSales + $otherSales) - ($completedCosts + $otherCosts),
                'profit_margin' => ($completedSales + $otherSales) > 0 ? 
                    ((($completedSales + $otherSales) - ($completedCosts + $otherCosts)) / ($completedSales + $otherSales)) * 100 : 0,
            ]
        ];
    }
}
