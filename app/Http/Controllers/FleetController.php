<?php

namespace App\Http\Controllers;

use App\Models\Fleet;
use App\Models\FleetType;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FleetController extends Controller
{
    /**
     * Display a listing of fleets.
     */
    public function index(Request $request): Response
    {
        $perPage = $request->get('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50]) ? (int) $perPage : 15;
        $search = trim((string) $request->get('search', ''));
        
        $fleetsQuery = Fleet::with(['fleetType'])->withCount('orderCosts');

        if ($search !== '') {
            $fleetsQuery->where(function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where('plate_number', 'like', $like)
                      ->orWhere('description', 'like', $like)
                      ->orWhereHas('fleetType', function ($q) use ($like) {
                          $q->where('name', 'like', $like);
                      });
            });
        }

        $fleets = $fleetsQuery->orderBy('plate_number')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('MasterData/Fleets/Index', [
            'fleets' => $fleets,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Show the form for creating a new fleet.
     */
    public function create(): Response
    {
        $fleetTypes = FleetType::orderBy('name')->get();
        
        return Inertia::render('MasterData/Fleets/Create', [
            'fleetTypes' => $fleetTypes,
        ]);
    }

    /**
     * Store a newly created fleet.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'plate_number' => 'required|string|max:255|unique:fleets',
            'description' => 'nullable|string',
            'fleet_type_id' => 'required|exists:fleet_types,id',
        ]);

        Fleet::create($validated);

        return redirect()->route('fleets.index')
            ->with('success', 'Fleet created successfully!');
    }

    /**
     * Display the specified fleet.
     */
    public function show(Fleet $fleet): Response
    {
        $fleet->load([
            'fleetType',
            'orderCosts' => function ($query) {
                $query->with([
                    'order' => function ($orderQuery) {
                        $orderQuery->with('customer:id,name');
                    },
                    'orderCostDetails',
                ])->orderBy('created_at', 'desc');
            }
        ]);

        // Calculate analytics data
        $analytics = $this->calculateFleetAnalytics($fleet);

        // Add total cost to each order cost
        $fleet->order_costs = $fleet->orderCosts->map(function ($orderCost) {
            $orderCost->total_cost = $orderCost->orderCostDetails->sum('amount');
            return $orderCost;
        });

        return Inertia::render('MasterData/Fleets/Show', [
            'fleet' => $fleet,
            'analytics' => $analytics,
        ]);
    }

    /**
     * Show the form for editing the specified fleet.
     */
    public function edit(Fleet $fleet): Response
    {
        $fleetTypes = FleetType::orderBy('name')->get();
        
        return Inertia::render('MasterData/Fleets/Edit', [
            'fleet' => $fleet,
            'fleetTypes' => $fleetTypes,
        ]);
    }

    /**
     * Update the specified fleet.
     */
    public function update(Request $request, Fleet $fleet)
    {
        $validated = $request->validate([
            'plate_number' => 'required|string|max:255|unique:fleets,plate_number,' . $fleet->id,
            'description' => 'nullable|string',
            'fleet_type_id' => 'required|exists:fleet_types,id',
        ]);

        $fleet->update($validated);

        return redirect()->route('fleets.index')
            ->with('success', 'Fleet updated successfully!');
    }

    /**
     * Remove the specified fleet.
     */
    public function destroy(Fleet $fleet)
    {
        // Check if fleet has order costs
        if ($fleet->orderCosts()->count() > 0) {
            return redirect()->route('fleets.index')
                ->with('error', 'Cannot delete fleet with existing order costs!');
        }

        $fleet->delete();

        return redirect()->route('fleets.index')
            ->with('success', 'Fleet deleted successfully!');
    }

    /**
     * Calculate fleet analytics (simplified)
     */
    private function calculateFleetAnalytics(Fleet $fleet): array
    {
        $orderCosts = $fleet->orderCosts;
        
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