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
        $perPage = $request->get('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50]) ? (int) $perPage : 15;
        $search = trim((string) $request->get('search', ''));
        
        $driversQuery = Driver::query();

        if ($search !== '') {
            $driversQuery->where(function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where('name', 'like', $like)
                      ->orWhere('phone', 'like', $like)
                      ->orWhere('email', 'like', $like);
            });
        }

        $drivers = $driversQuery->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('MasterData/Drivers/Index', [
            'drivers' => $drivers,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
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
     * Calculate driver analytics (simplified)
     */
    private function calculateDriverAnalytics(Driver $driver): array
    {
        return [
            'total' => [
                'count' => 0,
                'sales' => 0,
                'costs' => 0,
                'profit' => 0,
                'profit_margin' => 0,
            ],
        ];
    }
}