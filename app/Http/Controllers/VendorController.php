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
        
        $vendorsQuery = Vendor::withCount(['orderCosts', 'priceLists']);

        if ($search !== '') {
            $vendorsQuery->where(function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where('company', 'like', $like)
                      ->orWhere('pic', 'like', $like)
                      ->orWhere('city', 'like', $like)
                      ->orWhere('phone', 'like', $like);
            });
        }

        $vendors = $vendorsQuery->orderBy('company')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('MasterData/Vendors/Index', [
            'vendors' => $vendors,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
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
            'company' => 'required|string|max:255',
            'type' => 'required|in:pt,cv',
            'address' => 'required|string',
            'city' => 'required|string|max:255',
            'pic' => 'required|string|max:255',
            'title_pic' => 'required|string|max:255',
            'phone' => 'required|string|max:255',
            'moda' => 'required|array|min:1',
            'moda.*' => 'required|string|in:land,air,sea',
            'fleet' => 'required|string|max:255',
            'area_service_coverage' => 'required|string',
            'due_date' => 'nullable|integer|min:0',
        ]);

        // Convert moda array to comma-separated string
        $validated['moda'] = implode(',', $validated['moda']);

        Vendor::create($validated);

        return redirect()->route('vendors.index')
            ->with('success', 'Vendor created successfully!');
    }

    /**
     * Display the specified vendor.
     */
    public function show(Vendor $vendor): Response
    {
        $vendor->load([
            'orderCosts' => function ($query) {
                $query->with([
                    'order' => function ($orderQuery) {
                        $orderQuery->with('customer:id,name');
                    },
                    'orderCostDetails'
                ])->orderBy('created_at', 'desc');
            },
            'priceLists' => function ($query) {
                $query->orderBy('origin')->orderBy('destination');
            }
        ]);

        // Convert moda string to array for frontend display
        $vendor->moda = $vendor->moda ? explode(',', $vendor->moda) : [];

        // Calculate analytics data
        $analytics = $this->calculateVendorAnalytics($vendor);

        // Add total cost to each order cost
        $vendor->order_costs = $vendor->orderCosts->map(function ($orderCost) {
            $orderCost->total_cost = $orderCost->orderCostDetails->sum('amount');
            return $orderCost;
        });

        // If JSON request, return JSON response
        if (request()->wantsJson() || request()->expectsJson()) {
            return response()->json([
                'vendor' => $vendor,
                'analytics' => $analytics,
            ]);
        }

        return Inertia::render('MasterData/Vendors/Show', [
            'vendor' => $vendor,
            'analytics' => $analytics,
        ]);
    }

    /**
     * Show the form for editing the specified vendor.
     */
    public function edit(Vendor $vendor): Response
    {
        // Convert moda string to array for frontend
        $vendor->moda = $vendor->moda ? explode(',', $vendor->moda) : [];
        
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
            'company' => 'required|string|max:255',
            'type' => 'required|in:pt,cv',
            'address' => 'required|string',
            'city' => 'required|string|max:255',
            'pic' => 'required|string|max:255',
            'title_pic' => 'required|string|max:255',
            'phone' => 'required|string|max:255',
            'moda' => 'required|array|min:1',
            'moda.*' => 'required|string|in:land,air,sea',
            'fleet' => 'required|string|max:255',
            'area_service_coverage' => 'required|string',
            'due_date' => 'nullable|integer|min:0',
        ]);

        // Convert moda array to comma-separated string
        $validated['moda'] = implode(',', $validated['moda']);

        $vendor->update($validated);

        return redirect()->route('vendors.index')
            ->with('success', 'Vendor updated successfully!');
    }

    /**
     * Remove the specified vendor.
     */
    public function destroy(Vendor $vendor)
    {
        // Check if vendor has order costs
        if ($vendor->orderCosts()->count() > 0) {
            return redirect()->route('vendors.index')
                ->with('error', 'Cannot delete vendor with existing order costs!');
        }

        $vendor->delete();

        return redirect()->route('vendors.index')
            ->with('success', 'Vendor deleted successfully!');
    }

    /**
     * Calculate vendor analytics based on order costs
     */
    private function calculateVendorAnalytics(Vendor $vendor): array
    {
        $orderCosts = $vendor->orderCosts;
        
        return [
            'total' => [
                'count' => $orderCosts->count(),
                'sales' => 0,
                'costs' => 0,
                'profit' => 0,
                'profit_margin' => 0,
            ],
        ];
    }
}