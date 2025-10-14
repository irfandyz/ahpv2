<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class VendorController extends Controller
{
    /**
     * Display a listing of vendors.
     */
    public function index(Request $request): Response
    {
        $perPage = $request->get('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50]) ? (int) $perPage : 15;
        $search = trim((string) $request->get('search', ''));
        
        $vendorsQuery = Vendor::withCount(['expeditions' => function ($query) {
            $query->where('expedition_type', 'vendor');
        }]);

        if ($search !== '') {
            $vendorsQuery->where(function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where('company', 'like', $like)
                      ->orWhere('pic', 'like', $like)
                      ->orWhere('city', 'like', $like)
                      ->orWhere('fleet', 'like', $like)
                      ->orWhere('area_service_coverage', 'like', $like)
                      ->orWhere('moda', 'like', $like);
            });
        }

        $vendors = $vendorsQuery
            ->orderBy('company')
            ->paginate($perPage)
            ->appends($request->only(['search', 'per_page']));

        return Inertia::render('MasterData/Vendors/Index', [
            'vendors' => $vendors,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Display the specified vendor.
     */
    public function show(Vendor $vendor): Response
    {
        $vendor->load(['expeditions' => function ($query) {
            $query->with(['vendorCosts', 'fleetCosts'])
                  ->orderBy('created_at', 'desc');
        }]);

        // Calculate analytics data
        $analytics = $this->calculateVendorAnalytics($vendor);

        return Inertia::render('MasterData/Vendors/Show', [
            'vendor' => $vendor,
            'analytics' => $analytics,
        ]);
    }

    /**
     * Show the form for creating a new vendor.
     */
    public function create(): Response
    {
        return Inertia::render('MasterData/Vendors/Create');
    }

    /**
     * Store a newly created vendor.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'company' => 'required|string|unique:vendors',
            'address' => 'required|string',
            'city' => 'required|string',
            'pic' => 'required|string|max:255',
            'title_pic' => 'required|string|max:255',
            'phone' => 'required|string|max:255',
            'moda' => 'required',
            'fleet' => 'required|string',
            'area_service_coverage' => 'required|string',
            'due_date' => 'nullable|integer|min:0|max:365',
        ]);

        // Normalize moda: accept array, store as comma-separated string
        if (is_array($validated['moda'])) {
            $validated['moda'] = implode(',', array_map('trim', $validated['moda']));
        } else {
            $validated['moda'] = trim((string) $validated['moda']);
        }
        $vendor = Vendor::create($validated);

        return redirect()->route('vendors.index')
            ->with('success', 'Vendor created successfully!');
    }

    /**
     * Show the form for editing the specified vendor.
     */
    public function edit(Vendor $vendor): Response
    {
        return Inertia::render('MasterData/Vendors/Edit', [
            'vendor' => $vendor,
        ]);
    }

    /**
     * Update the specified vendor.
     */
    public function update(Request $request, Vendor $vendor)
    {
        $validated = $request->validate([
            'company' => 'required|string|unique:vendors,company,' . $vendor->id,
            'address' => 'required|string',
            'city' => 'required|string',
            'pic' => 'required|string|max:255',
            'title_pic' => 'required|string|max:255',
            'phone' => 'required|string|max:255',
            'moda' => 'required',
            'fleet' => 'required|string',
            'area_service_coverage' => 'required|string',
            'due_date' => 'nullable|integer|min:0|max:365',
        ]);

        // Normalize moda: accept array, store as comma-separated string
        if (is_array($validated['moda'])) {
            $validated['moda'] = implode(',', array_map('trim', $validated['moda']));
        } else {
            $validated['moda'] = trim((string) $validated['moda']);
        }

        $vendor->update($validated);

        return redirect()->route('vendors.index')
            ->with('success', 'Vendor updated successfully!');
    }

    /**
     * Remove the specified vendor.
     */
    public function destroy(Vendor $vendor)
    {
        // Check if vendor has expeditions
        if ($vendor->expeditions()->count() > 0) {
            return redirect()->route('vendors.index')
                ->with('error', 'Cannot delete vendor with existing expeditions!');
        }

        $vendor->delete();

        return redirect()->route('vendors.index')
            ->with('success', 'Vendor deleted successfully!');
    }

    /**
     * Calculate vendor analytics based on expeditions
     */
    private function calculateVendorAnalytics(Vendor $vendor): array
    {
        $expeditions = $vendor->expeditions;
        
        $completedExpeditions = $expeditions->where('status', 'completed');
        $otherExpeditions = $expeditions->where('status', '!=', 'completed');
        
        $completedSales = 0;
        $completedCosts = 0;
        $otherSales = 0;
        $otherCosts = 0;
        
        foreach ($expeditions as $expedition) {
            $salesAmount = 0;
            $totalCost = 0;
            
            if ($expedition->expedition_type === 'vendor' && $expedition->vendorCosts) {
                $salesAmount = $expedition->vendorCosts->sales_amount ?? 0;
                $totalCost = $expedition->vendorCosts->total_cost ?? 0;
            } elseif ($expedition->expedition_type === 'fleet' && $expedition->fleetCosts) {
                $salesAmount = $expedition->fleetCosts->sales_amount ?? 0;
                $totalCost = $expedition->fleetCosts->total_cost ?? 0;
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
