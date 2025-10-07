<?php

namespace App\Http\Controllers;

use App\Models\Expedition;
use App\Models\IndustrySector;
use App\Models\Route;
use App\Models\Vendor;
use App\Models\Fleet;
use App\Models\Driver;
use App\Models\ExpeditionCostFleet;
use App\Models\ExpeditionCostVendor;
use App\Models\ExpeditionOtherCost;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExpeditionController extends Controller
{
    /**
     * Display a listing of expeditions.
     */
    public function index(Request $request): Response
    {
        $perPage = $request->get('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50]) ? (int) $perPage : 15;
        
        $expeditions = Expedition::with([
            'user:id,name',
            'industrySector:id,name,description',
            'route:id,name,description,ratio_cost,moda',
            'vendor:id,company',
            'fleet.fleetType:id,name',
            'driver:id,name',
            'fleetCosts',
            'vendorCosts',
            'customer:id,name,address,phone,email,npwp,pic_name,pic_phone',
            'consignee:id,company,address,phone,email',
            'expeditionGoods.goodDetails',
            'charges'
        ])
        ->orderBy('created_at', 'desc')->get();
        
        
        return Inertia::render('Expeditions/Index', [
            'expeditions' => $expeditions,
        ]);
    }

    /**
     * Report Book page listing all expeditions with export.
     */
    public function report(): Response
    {
        $expeditions = Expedition::with([
            'user:id,name',
            'industrySector:id,name,description',
            'route:id,name,description,ratio_cost,moda',
            'vendor:id,company',
            'fleet.fleetType:id,name',
            'driver:id,name',
            'fleetCosts',
            'vendorCosts',
            'customer:id,name,address,phone,email,npwp,pic_name,pic_phone',
            'consignee:id,company,address,phone,email',
            'expeditionGoods.goodDetails'
        ])->orderBy('created_at', 'desc')->get();

        return Inertia::render('Expeditions/Report', [
            'expeditions' => $expeditions,
        ]);
    }

    /**
     * Show the form for creating a new expedition.
     */
    public function create(): Response
    {
        $industrySectors = IndustrySector::orderBy('name')->get(['id', 'name', 'description']);
        $routes = Route::orderBy('moda')->orderBy('name')->get(['id', 'name', 'description', 'ratio_cost', 'moda']);
        $vendors = Vendor::orderBy('company')->get(['id', 'company', 'address', 'city', 'pic', 'title_pic', 'phone', 'moda', 'fleet', 'area_service_coverage']);
        $fleets = Fleet::with('fleetType:id,name')->orderBy('plate_number')->get(['id', 'plate_number', 'description', 'fleet_type_id']);
        $drivers = Driver::orderBy('name')->get(['id', 'name', 'phone', 'email']);
        $customers = \App\Models\Customer::orderBy('name')->get(['id', 'name', 'address', 'phone', 'email', 'npwp', 'pic_name', 'pic_phone']);
        $consignees = \App\Models\Consignee::orderBy('company')->get(['id', 'company', 'address', 'phone', 'email']);

        return Inertia::render('Expeditions/Create', [
            'industrySectors' => $industrySectors,
            'routes' => $routes,
            'vendors' => $vendors,
            'fleets' => $fleets,
            'drivers' => $drivers,
            'customers' => $customers,
            'consignees' => $consignees,
        ]);
    }

    /**
     * Store a newly created expedition.
     */
    public function store(Request $request)
    {

        $validated = $request->validate([
            'order_number' => 'required|string|max:255|unique:expeditions,order_number',
            'input_date' => 'required|string|max:255',
            'etd' => 'required|date',
            'origin' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'distance' => 'required|integer|min:0',
            'description' => 'nullable|string|max:1000',
            'industry_sector_id' => 'required|exists:industry_sectors,id',
            'route_id' => 'required|exists:routes,id',
            'detail_route' => 'nullable|string|max:1000',
            'expedition_type' => 'required|in:vendor,fleet',
            'vendor_id' => 'nullable|exists:vendors,id',
            'fleet_id' => 'nullable|exists:fleets,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'customer_id' => 'required|exists:customers,id',
            'consignee_id' => 'required|exists:consignees,id',
            'eta' => 'required|date',
            // Cost fields for fleet expeditions
            'sales_amount' => 'nullable|integer|min:0',
            'sales_total' => 'nullable|integer|min:0',
            'sales_percentage' => 'nullable|numeric|min:0|max:100',
            'deposit_cost' => 'nullable|integer|min:0',
            'deposit_date' => 'nullable|date',
            'transportation_cost' => 'nullable|integer|min:0',
            'fuel_cost' => 'nullable|integer|min:0',
            'tolling_cost' => 'nullable|integer|min:0',
            'port_cost' => 'nullable|integer|min:0',
            'insurance_cost' => 'nullable|integer|min:0',
            'driver_cost' => 'nullable|integer|min:0',
            'other_cost' => 'nullable|integer|min:0',
            // Cost fields for vendor expeditions - new structure
            'origin_cost' => 'nullable|integer|min:0',
            'freight_cost' => 'nullable|integer|min:0',
            'destination_cost' => 'nullable|integer|min:0',
            'insurance_cost' => 'nullable|integer|min:0',
            // Description fields
            'vendor_description' => 'nullable|string|max:1000',
            'fleet_description' => 'nullable|string|max:1000',
            // Other costs
            'other_costs' => 'nullable|array',
            'other_costs.*.name' => 'required_with:other_costs|string|max:255',
            'other_costs.*.amount' => 'required_with:other_costs|integer|min:0',
            'other_costs.*.description' => 'nullable|string|max:1000',
        ]);

        // Ensure proper field combinations based on expedition type
        if (!empty($validated['vendor_id'])) {
            // If vendor is selected, fleet_id and driver_id should be null
            $validated['fleet_id'] = null;
            $validated['driver_id'] = null;
        } elseif (!empty($validated['fleet_id'])) {
            // If fleet is selected, vendor_id should be null and driver_id is required
            $validated['vendor_id'] = null;
            if (empty($validated['driver_id'])) {
                return back()->withErrors(['driver_id' => 'Driver is required when using own fleet.']);
            }
        } else {
            // Neither vendor nor fleet is selected
            return back()->withErrors(['vendor_id' => 'Either vendor or fleet vehicle must be selected.']);
        }

        $validated['user_id'] = auth()->id();

        // Create the expedition
        $expedition = Expedition::create($validated);
        
        // Get tax percentage from request (sent from frontend cost configuration)
        $taxPercentage = $request->input('tax_percentage', 11); // Default to 11% if not provided
        
        // Create cost records based on expedition type
        if ($expedition->expedition_type === 'fleet') {
            // Create fleet cost record
            ExpeditionCostFleet::create([
                'expedition_id' => $expedition->id,
                'sales_amount' => $validated['sales_amount'] ?? null,
                'sales_total' => $validated['sales_total'] ?? null,
                'sales_percentage' => $validated['sales_percentage'] ?? null,
                'tax_percentage' => $taxPercentage,
                'deposit_cost' => $validated['deposit_cost'] ?? null,
                'deposit_date' => $validated['deposit_date'] ?? null,
                'transportation_cost' => $validated['transportation_cost'] ?? null,
                'fuel_cost' => $validated['fuel_cost'] ?? null,
                'tolling_cost' => $validated['tolling_cost'] ?? null,
                'port_cost' => $validated['port_cost'] ?? null,
                'insurance_cost' => $validated['insurance_cost'] ?? null,
                'driver_cost' => $validated['driver_cost'] ?? null,
                'other_cost' => $validated['other_cost'] ?? null,
                'description' => $validated['fleet_description'] ?? null,
                'total_cost' => ($validated['transportation_cost'] ?? 0) + ($validated['fuel_cost'] ?? 0) + ($validated['tolling_cost'] ?? 0) + ($validated['port_cost'] ?? 0) + ($validated['insurance_cost'] ?? 0) + ($validated['driver_cost'] ?? 0) + ($validated['deposit_cost'] ?? 0) + ($validated['other_cost'] ?? 0),
            ]);
        } elseif ($expedition->expedition_type === 'vendor') {
            // Create vendor cost record
            ExpeditionCostVendor::create([
                'expedition_id' => $expedition->id,
                'sales_amount' => $validated['sales_amount'] ?? null,
                'sales_total' => $validated['sales_total'] ?? null,
                'sales_percentage' => $validated['sales_percentage'] ?? null,
                'tax_percentage' => $taxPercentage,
                'origin_cost' => $validated['origin_cost'] ?? null,
                'freight_cost' => $validated['freight_cost'] ?? null,
                'destination_cost' => $validated['destination_cost'] ?? null,
                'insurance_cost' => $validated['insurance_cost'] ?? null,
                'deposit_cost' => $validated['deposit_cost'] ?? null,
                'deposit_date' => $validated['deposit_date'] ?? null,
                'other_cost' => $validated['other_cost'] ?? null,
                'description' => $validated['vendor_description'] ?? null,
                'total_cost' => ($validated['origin_cost'] ?? 0) + ($validated['freight_cost'] ?? 0) + ($validated['destination_cost'] ?? 0) + ($validated['insurance_cost'] ?? 0) + ($validated['other_cost'] ?? 0),
            ]);
        }

        // Create other costs if provided
        if (!empty($validated['other_costs'])) {
            foreach ($validated['other_costs'] as $otherCost) {
                ExpeditionOtherCost::create([
                    'expedition_id' => $expedition->id,
                    'name' => $otherCost['name'],
                    'amount' => $otherCost['amount'],
                    'description' => $otherCost['description'] ?? null,
                ]);
            }
        }

        return redirect()->route('expeditions.index')
            ->with('success', 'Expedition created successfully!');
    }

    /**
     * Update expedition status.
     */
    public function updateStatus(Request $request, Expedition $expedition)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,in_progress,completed,cancelled,on_hold',
            'charge_amount' => 'nullable|numeric|min:0',
            'charge_description' => 'nullable|string|max:255',
        ]);

        $expedition->update([
            'status' => $validated['status']
        ]);

        // If status is cancelled and charge data is provided, create a charge
        if ($validated['status'] === 'cancelled') {
            if ($expedition->charges()->count() > 0) {
                $expedition->charges()->delete();
            }
            $expedition->charges()->create([
                'amount' => $validated['charge_amount']??0,
                'description' => $validated['charge_description'] ?? 'Cancellation charge',
            ]);
        }else{
            $expedition->charges()->delete();
        }

        return back()->with('success', 'Expedition status updated successfully!');
    }

    /**
     * Add a charge to the expedition.
     */
    public function addCharge(Request $request, Expedition $expedition)
    {
        // Only allow charges for cancelled expeditions
        if ($expedition->status !== 'cancelled') {
            return back()->with('error', 'Charges can only be added to cancelled expeditions.');
        }

        // Only allow one charge per expedition
        if ($expedition->charges()->count() > 0) {
            return back()->with('error', 'Only one charge is allowed per expedition.');
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'description' => 'required|string|max:255',
        ]);

        $charge = $expedition->charges()->create([
            'amount' => $validated['amount'],
            'description' => $validated['description'],
        ]);

        return back()->with('success', 'Charge added successfully!');
    }

    /**
     * Update a charge.
     */
    public function updateCharge(Request $request, Expedition $expedition, $chargeId)
    {
        // Only allow charge updates for cancelled expeditions
        if ($expedition->status !== 'cancelled') {
            return back()->with('error', 'Charges can only be updated for cancelled expeditions.');
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'description' => 'required|string|max:255',
        ]);

        $charge = $expedition->charges()->findOrFail($chargeId);
        $charge->update([
            'amount' => $validated['amount'],
            'description' => $validated['description'],
        ]);

        return back()->with('success', 'Charge updated successfully!');
    }

    /**
     * Delete a charge.
     */
    public function deleteCharge(Expedition $expedition, $chargeId)
    {
        // Only allow charge deletion for cancelled expeditions
        if ($expedition->status !== 'cancelled') {
            return back()->with('error', 'Charges can only be deleted for cancelled expeditions.');
        }

        $charge = $expedition->charges()->findOrFail($chargeId);
        $charge->delete();

        return back()->with('success', 'Charge deleted successfully!');
    }



    /**
     * Display the specified expedition.
     */
    public function show(Expedition $expedition): Response
    {
        $expedition->load([
            'user:id,name,signature',
            'industrySector:id,name,description',
            'route:id,name,description,ratio_cost,moda',
            'vendor:id,company,address,city,pic,title_pic,phone,moda,fleet,area_service_coverage',
            'driver:id,name,phone,email,address',
            'fleet.fleetType:id,name,description',
            'fleetCosts',
            'vendorCosts',
            'customer:id,name,address,phone,email,npwp,pic_name,pic_phone',
            'consignee:id,company,address,phone,email',
            'expeditionGoods.goodDetails',
            'charges',
            'documents',
            'otherCosts'
        ]);

        // Merge cost data into expedition object for easier access in the form
        if ($expedition->expedition_type === 'fleet' && $expedition->fleetCosts) {
            $expedition->sales_amount = $expedition->fleetCosts->sales_amount;
            $expedition->sales_total = $expedition->fleetCosts->sales_total;
            $expedition->sales_percentage = $expedition->fleetCosts->sales_percentage;
            $expedition->deposit_cost = $expedition->fleetCosts->deposit_cost;
            $expedition->deposit_date = $expedition->fleetCosts->deposit_date;
            $expedition->transportation_cost = $expedition->fleetCosts->transportation_cost;
            $expedition->fuel_cost = $expedition->fleetCosts->fuel_cost;
            $expedition->tolling_cost = $expedition->fleetCosts->tolling_cost;
            $expedition->port_cost = $expedition->fleetCosts->port_cost;
            $expedition->insurance_cost = $expedition->fleetCosts->insurance_cost;
            $expedition->driver_cost = $expedition->fleetCosts->driver_cost;
            $expedition->other_cost = $expedition->fleetCosts->other_cost;
            $expedition->fleet_description = $expedition->fleetCosts->description;
            $expedition->tax_percentage = $expedition->fleetCosts->tax_percentage;
        } elseif ($expedition->expedition_type === 'vendor' && $expedition->vendorCosts) {
            $expedition->sales_amount = $expedition->vendorCosts->sales_amount;
            $expedition->sales_total = $expedition->vendorCosts->sales_total;
            $expedition->sales_percentage = $expedition->vendorCosts->sales_percentage;
            $expedition->deposit_cost = $expedition->vendorCosts->deposit_cost;
            $expedition->deposit_date = $expedition->vendorCosts->deposit_date;
            // New vendor cost structure
            $expedition->origin_cost = $expedition->vendorCosts->origin_cost;
            $expedition->freight_cost = $expedition->vendorCosts->freight_cost;
            $expedition->destination_cost = $expedition->vendorCosts->destination_cost;
            $expedition->insurance_cost = $expedition->vendorCosts->insurance_cost;
            $expedition->other_cost = $expedition->vendorCosts->other_cost;
            $expedition->vendor_description = $expedition->vendorCosts->description;
            $expedition->tax_percentage = $expedition->vendorCosts->tax_percentage;
        }

        return Inertia::render('Expeditions/Show', [
            'expedition' => $expedition,
        ]);
    }

    /**
     * Show the form for editing the specified expedition.
     */
    public function edit(Expedition $expedition): Response
    {
        $expedition->load([
            'user:id,name',
            'industrySector:id,name,description',
            'route:id,name,description,ratio_cost,moda',
            'vendor:id,company,address,city,pic,title_pic,phone,moda,fleet,area_service_coverage',
            'driver:id,name,phone,email,address',
            'fleet.fleetType:id,name,description',
            'fleetCosts',
            'vendorCosts',
            'customer:id,name,address,phone,email,npwp,pic_name,pic_phone',
            'consignee:id,company,address,phone,email',
            'expeditionGoods.goodDetails',
            'otherCosts'
        ]);

        // Dates are already in Y-m-d format from database

        // Merge cost data into expedition object for easier access in the form
        if ($expedition->expedition_type === 'fleet' && $expedition->fleetCosts) {
            $expedition->sales_amount = $expedition->fleetCosts->sales_amount;
            $expedition->sales_total = $expedition->fleetCosts->sales_total;
            $expedition->sales_percentage = $expedition->fleetCosts->sales_percentage;
            $expedition->deposit_cost = $expedition->fleetCosts->deposit_cost;
            $expedition->deposit_date = $expedition->fleetCosts->deposit_date;
            $expedition->transportation_cost = $expedition->fleetCosts->transportation_cost;
            $expedition->fuel_cost = $expedition->fleetCosts->fuel_cost;
            $expedition->tolling_cost = $expedition->fleetCosts->tolling_cost;
            $expedition->port_cost = $expedition->fleetCosts->port_cost;
            $expedition->insurance_cost = $expedition->fleetCosts->insurance_cost;
            $expedition->driver_cost = $expedition->fleetCosts->driver_cost;
            $expedition->other_cost = $expedition->fleetCosts->other_cost;
            $expedition->fleet_description = $expedition->fleetCosts->description;
        } elseif ($expedition->expedition_type === 'vendor' && $expedition->vendorCosts) {
            $expedition->sales_amount = $expedition->vendorCosts->sales_amount;
            $expedition->sales_total = $expedition->vendorCosts->sales_total;
            $expedition->sales_percentage = $expedition->vendorCosts->sales_percentage;
            $expedition->deposit_cost = $expedition->vendorCosts->deposit_cost;
            $expedition->deposit_date = $expedition->vendorCosts->deposit_date;
            // New vendor cost structure
            $expedition->origin_cost = $expedition->vendorCosts->origin_cost;
            $expedition->freight_cost = $expedition->vendorCosts->freight_cost;
            $expedition->destination_cost = $expedition->vendorCosts->destination_cost;
            $expedition->insurance_cost = $expedition->vendorCosts->insurance_cost;
            $expedition->other_cost = $expedition->vendorCosts->other_cost;
            $expedition->vendor_description = $expedition->vendorCosts->description;
        }

        $industrySectors = IndustrySector::orderBy('name')->get(['id', 'name', 'description']);
        $routes = Route::orderBy('moda')->orderBy('name')->get(['id', 'name', 'description', 'ratio_cost', 'moda']);
        $vendors = Vendor::orderBy('company')->get(['id', 'company', 'address', 'city', 'pic', 'title_pic', 'phone', 'moda', 'fleet', 'area_service_coverage']);
        $fleets = Fleet::with('fleetType:id,name')->orderBy('plate_number')->get(['id', 'plate_number', 'description', 'fleet_type_id']);
        $drivers = Driver::orderBy('name')->get(['id', 'name', 'phone', 'email']);
        $customers = \App\Models\Customer::orderBy('name')->get(['id', 'name', 'address', 'phone', 'email', 'npwp', 'pic_name', 'pic_phone']);
        $consignees = \App\Models\Consignee::orderBy('company')->get(['id', 'company', 'address', 'phone', 'email']);

        return Inertia::render('Expeditions/Edit', [
            'expedition' => $expedition,
            'industrySectors' => $industrySectors,
            'routes' => $routes,
            'vendors' => $vendors,
            'fleets' => $fleets,
            'drivers' => $drivers,
            'customers' => $customers,
            'consignees' => $consignees,
        ]);
    }

    /**
     * Update the specified expedition.
     */
    public function update(Request $request, Expedition $expedition)
    {
        $validated = $request->validate([
            'order_number' => 'required|string|max:255|unique:expeditions,order_number,' . $expedition->id,
            'input_date' => 'required|string|max:255',
            'etd' => 'required|date',
            'origin' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'distance' => 'required|integer|min:0',
            'description' => 'nullable|string|max:1000',
            'industry_sector_id' => 'required|exists:industry_sectors,id',
            'route_id' => 'required|exists:routes,id',
            'detail_route' => 'nullable|string|max:1000',
            'expedition_type' => 'required|in:vendor,fleet',
            'vendor_id' => 'nullable|exists:vendors,id',
            'fleet_id' => 'nullable|exists:fleets,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'customer_id' => 'required|exists:customers,id',
            'consignee_id' => 'required|exists:consignees,id',
            'eta' => 'required|date',
            // Cost fields for fleet expeditions
            'sales_amount' => 'nullable|integer|min:0',
            'sales_total' => 'nullable|integer|min:0',
            'sales_percentage' => 'nullable|integer|min:0|max:100',
            'deposit_cost' => 'nullable|integer|min:0',
            'deposit_date' => 'nullable|date',
            'transportation_cost' => 'nullable|integer|min:0',
            'fuel_cost' => 'nullable|integer|min:0',
            'tolling_cost' => 'nullable|integer|min:0',
            'port_cost' => 'nullable|integer|min:0',
            'insurance_cost' => 'nullable|integer|min:0',
            'driver_cost' => 'nullable|integer|min:0',
            'other_cost' => 'nullable|integer|min:0',
            // Cost fields for vendor expeditions - new structure
            'origin_cost' => 'nullable|integer|min:0',
            'freight_cost' => 'nullable|integer|min:0',
            'destination_cost' => 'nullable|integer|min:0',
            'insurance_cost' => 'nullable|integer|min:0',
            // Description fields
            'vendor_description' => 'nullable|string|max:1000',
            'fleet_description' => 'nullable|string|max:1000',
            // Other costs
            'other_costs' => 'nullable|array',
            'other_costs.*.name' => 'required_with:other_costs|string|max:255',
            'other_costs.*.amount' => 'required_with:other_costs|integer|min:0',
            'other_costs.*.description' => 'nullable|string|max:1000',
        ]);

        // Ensure proper field combinations based on expedition type
        if (!empty($validated['vendor_id'])) {
            // If vendor is selected, fleet_id and driver_id should be null
            $validated['fleet_id'] = null;
            $validated['driver_id'] = null;
        } elseif (!empty($validated['fleet_id'])) {
            // If fleet is selected, vendor_id should be null and driver_id is required
            $validated['vendor_id'] = null;
            if (empty($validated['driver_id'])) {
                return back()->withErrors(['driver_id' => 'Driver is required when using own fleet.']);
            }
        } else {
            // Neither vendor nor fleet is selected
            return back()->withErrors(['vendor_id' => 'Either vendor or fleet vehicle must be selected.']);
        }

        $expedition->update($validated);

        // Get tax percentage from request (sent from frontend cost configuration)
        $taxPercentage = $request->input('tax_percentage', 11); // Default to 11% if not provided
        
        // Update or create cost records based on expedition type
        if ($expedition->expedition_type === 'fleet') {
            // Calculate total cost for fleet
            $totalFleetCost = ($validated['transportation_cost'] ?? 0) + 
                             ($validated['fuel_cost'] ?? 0) + 
                             ($validated['tolling_cost'] ?? 0) + 
                             ($validated['port_cost'] ?? 0) + 
                             ($validated['insurance_cost'] ?? 0) + 
                             ($validated['driver_cost'] ?? 0) + 
                             ($validated['deposit_cost'] ?? 0) + 
                             ($validated['other_cost'] ?? 0);

            // Update or create fleet cost record
            $expedition->fleetCosts()->updateOrCreate(
                ['expedition_id' => $expedition->id],
                [
                    'sales_amount' => $validated['sales_amount'] ?? null,
                    'sales_total' => $validated['sales_total'] ?? null,
                    'sales_percentage' => $validated['sales_percentage'] ?? null,
                    'tax_percentage' => $taxPercentage,
                    'deposit_cost' => $validated['deposit_cost'] ?? null,
                    'deposit_date' => $validated['deposit_date'] ?? null,
                    'transportation_cost' => $validated['transportation_cost'] ?? null,
                    'fuel_cost' => $validated['fuel_cost'] ?? null,
                    'tolling_cost' => $validated['tolling_cost'] ?? null,
                    'port_cost' => $validated['port_cost'] ?? null,
                    'insurance_cost' => $validated['insurance_cost'] ?? null,
                    'driver_cost' => $validated['driver_cost'] ?? null,
                    'other_cost' => $validated['other_cost'] ?? null,
                    'description' => $validated['fleet_description'] ?? null,
                    'total_cost' => $totalFleetCost,
                ]
            );

            // Delete vendor cost record if it exists
            $expedition->vendorCosts()->delete();
        } elseif ($expedition->expedition_type === 'vendor') {
            // Calculate total cost for vendor
            $totalVendorCost = ($validated['origin_cost'] ?? 0) + 
                              ($validated['freight_cost'] ?? 0) + 
                              ($validated['destination_cost'] ?? 0) + 
                              ($validated['insurance_cost'] ?? 0) + 
                              ($validated['other_cost'] ?? 0);

            // Update or create vendor cost record
            $expedition->vendorCosts()->updateOrCreate(
                ['expedition_id' => $expedition->id],
                [
                    'sales_amount' => $validated['sales_amount'] ?? null,
                    'sales_total' => $validated['sales_total'] ?? null,
                    'sales_percentage' => $validated['sales_percentage'] ?? null,
                    'tax_percentage' => $taxPercentage,
                    'origin_cost' => $validated['origin_cost'] ?? null,
                    'freight_cost' => $validated['freight_cost'] ?? null,
                    'destination_cost' => $validated['destination_cost'] ?? null,
                    'insurance_cost' => $validated['insurance_cost'] ?? null,
                    'deposit_cost' => $validated['deposit_cost'] ?? null,
                    'deposit_date' => $validated['deposit_date'] ?? null,
                    'other_cost' => $validated['other_cost'] ?? null,
                    'description' => $validated['vendor_description'] ?? null,
                    'total_cost' => $totalVendorCost,
                ]
            );

            // Delete fleet cost record if it exists
            $expedition->fleetCosts()->delete();
        }

        // Update other costs - delete existing and create new ones
        $expedition->otherCosts()->delete();
        if (!empty($validated['other_costs'])) {
            foreach ($validated['other_costs'] as $otherCost) {
                ExpeditionOtherCost::create([
                    'expedition_id' => $expedition->id,
                    'name' => $otherCost['name'],
                    'amount' => $otherCost['amount'],
                    'description' => $otherCost['description'] ?? null,
                ]);
            }
        }

        return redirect()->route('expeditions.index')
            ->with('success', 'Expedition updated successfully!');
    }

    /**
     * Print shipping instruction for the specified expedition.
     */
    public function printShippingInstruction(Expedition $expedition): Response
    {
        $expedition->load([
            'user:id,name,signature',
            'industrySector:id,name,description',
            'route:id,name,description,ratio_cost,moda',
            'vendor:id,company,address,city,pic,title_pic,phone,moda,fleet,area_service_coverage',
            'fleet.fleetType:id,name',
            'driver:id,name,phone,email',
            'customer:id,name,address,phone,email,npwp,pic_name,pic_phone',
            'consignee:id,company,address,phone,email',
            'expeditionGoods.goodDetails'
        ]);
        return Inertia::render('Expeditions/PrintShippingInstruction', [
            'expedition' => $expedition,
        ]);
    }

    /**
     * Print consignment note for the specified expedition.
     */
    public function printConsignmentNote(Expedition $expedition): Response
    {
        $expedition->load([
            'user:id,name,signature',
            'industrySector:id,name,description',
            'route:id,name,description,ratio_cost,moda',
            'vendor:id,company,address,city,pic,title_pic,phone,moda,fleet,area_service_coverage',
            'fleet.fleetType:id,name',
            'driver:id,name,phone,email',
            'customer:id,name,address,phone,email,npwp,pic_name,pic_phone',
            'consignee:id,company,address,phone,email',
            'expeditionGoods.goodDetails'
        ]);
        return Inertia::render('Expeditions/PrintConsignmentNote', [
            'expedition' => $expedition,
        ]);
    }

    /**
     * Print dispatch/receive for the specified expedition.
     */
    public function printDispatchReceive(Expedition $expedition): Response
    {
        $expedition->load([
            'user:id,name,signature',
            'route:id,name,description,ratio_cost,moda',
            'vendor:id,company,address,pic',
            'fleet:id,plate_number,description,fleet_type_id',
            'fleet.fleetType:id,name',
            'driver:id,name',
            'customer:id,name,address,phone,email,pic_name,pic_phone',
            'consignee:id,company,address,phone,email',
            'expeditionGoods.goodDetails'
        ]);

        return Inertia::render('Expeditions/PrintDispatchReceive', [
            'expedition' => $expedition,
        ]);
    }

    /**
     * Show goods for the specified expedition.
     */
    public function showGoods(Expedition $expedition): Response
    {
        $expedition->load([
            'expeditionGoods.goodDetails',
            'user:id,name',
            'customer:id,name',
            'consignee:id,company',
            'route:id,name,description,ratio_cost,moda',
            'fleetCosts',
            'vendorCosts'
        ]);

        // Merge cost data into expedition object for easier access in the form
        if ($expedition->expedition_type === 'fleet' && $expedition->fleetCosts) {
            $expedition->sales_amount = $expedition->fleetCosts->sales_amount;
            $expedition->sales_total = $expedition->fleetCosts->sales_total;
            $expedition->sales_percentage = $expedition->fleetCosts->sales_percentage;
            $expedition->deposit_cost = $expedition->fleetCosts->deposit_cost;
            $expedition->deposit_date = $expedition->fleetCosts->deposit_date;
            $expedition->transportation_cost = $expedition->fleetCosts->transportation_cost;
            $expedition->fuel_cost = $expedition->fleetCosts->fuel_cost;
            $expedition->tolling_cost = $expedition->fleetCosts->tolling_cost;
            $expedition->port_cost = $expedition->fleetCosts->port_cost;
            $expedition->insurance_cost = $expedition->fleetCosts->insurance_cost;
            $expedition->driver_cost = $expedition->fleetCosts->driver_cost;
            $expedition->other_cost = $expedition->fleetCosts->other_cost;
            $expedition->fleet_description = $expedition->fleetCosts->description;
            $expedition->tax_percentage = $expedition->fleetCosts->tax_percentage;
        } elseif ($expedition->expedition_type === 'vendor' && $expedition->vendorCosts) {
            $expedition->sales_amount = $expedition->vendorCosts->sales_amount;
            $expedition->sales_total = $expedition->vendorCosts->sales_total;
            $expedition->sales_percentage = $expedition->vendorCosts->sales_percentage;
            $expedition->deposit_cost = $expedition->vendorCosts->deposit_cost;
            $expedition->deposit_date = $expedition->vendorCosts->deposit_date;
            // New vendor cost structure
            $expedition->origin_cost = $expedition->vendorCosts->origin_cost;
            $expedition->freight_cost = $expedition->vendorCosts->freight_cost;
            $expedition->destination_cost = $expedition->vendorCosts->destination_cost;
            $expedition->insurance_cost = $expedition->vendorCosts->insurance_cost;
            $expedition->other_cost = $expedition->vendorCosts->other_cost;
            $expedition->vendor_description = $expedition->vendorCosts->description;
            $expedition->tax_percentage = $expedition->vendorCosts->tax_percentage;
        }

        return Inertia::render('Expeditions/Goods/Show', [
            'expedition' => $expedition,
        ]);
    }

    /**
     * Show the form for creating goods for the specified expedition.
     */
    public function createGoods(Expedition $expedition): Response
    {
        $expedition->load([
            'user:id,name',
            'customer:id,name',
            'consignee:id,company',
            'route:id,name,description,ratio_cost,moda',
            'expeditionGoods.goodDetails',
            'fleetCosts',
            'vendorCosts'
        ]);

        return Inertia::render('Expeditions/Goods/Create', [
            'expedition' => $expedition,
        ]);
    }

    /**
     * Show the form for editing goods for the specified expedition.
     */
    public function editGoods(Expedition $expedition): Response
    {
        $expedition->load([
            'expeditionGoods.goodDetails',
            'user:id,name',
            'customer:id,name',
            'consignee:id,company',
            'route:id,name,description,ratio_cost,moda',
            'fleetCosts',
            'vendorCosts'
        ]);

        return Inertia::render('Expeditions/Goods/Edit', [
            'expedition' => $expedition,
        ]);
    }

    /**
     * Store goods for the specified expedition.
     */
    public function storeGoods(Request $request, Expedition $expedition)
    {
        $validated = $request->validate([
            'remark_dispatch' => 'nullable|string|max:255',
            'remark_receive' => 'nullable|string|max:255',
            'date_dispatch' => 'nullable|date',
            'date_receive' => 'nullable|date',
            'total_goods' => 'nullable|integer|min:0',
            'gross_weight' => 'nullable|integer|min:0',
            'dimension_total' => 'nullable|numeric|min:0',
            'packaging' => 'nullable|string|max:255',
            'good_description' => 'nullable|string',
            'special_instruction' => 'nullable|string',
            'goods' => 'required|array|min:1',
            'goods.*.name' => 'required|string|max:255',
            'goods.*.quantity' => 'required|string|max:255',
            'goods.*.unit' => 'required|string|max:255',
            'goods.*.length' => 'nullable|numeric|min:0|max:999999.99',
            'goods.*.width' => 'nullable|numeric|min:0|max:999999.99',
            'goods.*.height' => 'nullable|numeric|min:0|max:999999.99',
            'goods.*.remark' => 'nullable|string|max:255',
            'goods.*.type' => 'required|in:quantity,volume',
            'sales_amount' => 'nullable|numeric|min:0',
        ]);

        // Create or update expedition goods (header)
        $expeditionGoods = $expedition->expeditionGoods()->updateOrCreate(
            ['expedition_id' => $expedition->id],
            [
                'remark_dispatch' => $validated['remark_dispatch'],
                'remark_receive' => $validated['remark_receive'],
                'date_dispatch' => $validated['date_dispatch'],
                'date_receive' => $validated['date_receive'],
                'total_goods' => $validated['total_goods'],
                'gross_weight' => $validated['gross_weight'],
                'dimension_total' => $validated['dimension_total'],
                'packaging' => $validated['packaging'],
                'good_description' => $validated['good_description'],
                'special_instruction' => $validated['special_instruction'],
                'ratio_cost' => $expedition->route->ratio_cost,
            ]
        );

        // If details exist from a previous save, clear them first
        $expeditionGoods->goodDetails()->delete();

        // Create good details and calculate total volume
        $totalVolume = 0.0;
        foreach ($validated['goods'] as $good) {
            $length = isset($good['length']) ? (float) $good['length'] : 0.0;
            $width = isset($good['width']) ? (float) $good['width'] : 0.0;
            $height = isset($good['height']) ? (float) $good['height'] : 0.0;
            $quantity = (float) $good['quantity'];
            $type = $good['type'];

            // Calculate volume based on selected type
            if ($type === 'volume') {
                $ratioCost = (float) ($expedition->route->ratio_cost ?? 1);
                $calculatedVolume = ($height * $width * $length) / ($ratioCost ?: 1);
                $finalVolume = $calculatedVolume;
            } else { // quantity
                $finalVolume = $quantity;
            }

            $expeditionGoods->goodDetails()->create([
                'name' => $good['name'],
                'quantity' => $good['quantity'],
                'unit' => $good['unit'],
                'length' => $length ?: null,
                'width' => $width ?: null,
                'height' => $height ?: null,
                'remark' => $good['remark'] ?? null,
                'type' => $type,
                'total_volume' => $finalVolume,
            ]);

            $totalVolume += $finalVolume;
        }

        // Keep dimension_total in sync with calculated total volume
        $expeditionGoods->update([
            'dimension_total' => $totalVolume,
        ]);

        // Optionally update sales_amount on the related cost record
        if (array_key_exists('sales_amount', $validated) && $validated['sales_amount'] !== null) {
            if ($expedition->expedition_type === 'vendor') {
                if ($expedition->vendorCosts) {
                    $expedition->vendorCosts()->update(['sales_amount' => $validated['sales_amount']]);
                } else {
                    $expedition->vendorCosts()->create([
                        'sales_amount' => $validated['sales_amount'],
                    ]);
                }
            } elseif ($expedition->expedition_type === 'fleet') {
                if ($expedition->fleetCosts) {
                    $expedition->fleetCosts()->update(['sales_amount' => $validated['sales_amount']]);
                } else {
                    $expedition->fleetCosts()->create([
                        'sales_amount' => $validated['sales_amount'],
                    ]);
                }
            }
        }

        return redirect()->route('expeditions.goods.show', $expedition)
            ->with('success', 'Goods created successfully!');
    }

    /**
     * Update goods for the specified expedition.
     */
    public function updateGoods(Request $request, Expedition $expedition)
    {
        $validated = $request->validate([
            'remark_dispatch' => 'nullable|string|max:255',
            'remark_receive' => 'nullable|string|max:255',
            'date_dispatch' => 'nullable|date',
            'date_receive' => 'nullable|date',
            'total_goods' => 'nullable|integer|min:0',
            'gross_weight' => 'nullable|integer|min:0',
            'dimension_total' => 'nullable|numeric|min:0',
            'packaging' => 'nullable|string|max:255',
            'good_description' => 'nullable|string',
            'special_instruction' => 'nullable|string',
            'goods' => 'required|array|min:1',
            'goods.*.name' => 'required|string|max:255',
            'goods.*.quantity' => 'required|string|max:255',
            'goods.*.unit' => 'required|string|max:255',
            'goods.*.length' => 'nullable|numeric|min:0|max:999999.99',
            'goods.*.width' => 'nullable|numeric|min:0|max:999999.99',
            'goods.*.height' => 'nullable|numeric|min:0|max:999999.99',
            'goods.*.remark' => 'nullable|string|max:255',
            'goods.*.type' => 'required|in:quantity,volume',
            'sales_amount' => 'nullable|numeric|min:0',
        ]);

        // Update or create expedition goods (header)
        $expeditionGoods = $expedition->expeditionGoods()->updateOrCreate(
            ['expedition_id' => $expedition->id],
            [
                'remark_dispatch' => $validated['remark_dispatch'],
                'remark_receive' => $validated['remark_receive'],
                'date_dispatch' => $validated['date_dispatch'],
                'date_receive' => $validated['date_receive'],
                'total_goods' => $validated['total_goods'],
                'gross_weight' => $validated['gross_weight'],
                'dimension_total' => $validated['dimension_total'],
                'packaging' => $validated['packaging'],
                'good_description' => $validated['good_description'],
                'special_instruction' => $validated['special_instruction'],
                'ratio_cost' => $expedition->route->ratio_cost,
            ]
        );

        // Delete existing good details and create new ones
        $expeditionGoods->goodDetails()->delete();
        
        $totalVolume = 0.0;
        foreach ($validated['goods'] as $good) {
            $length = isset($good['length']) ? (float) $good['length'] : 0.0;
            $width = isset($good['width']) ? (float) $good['width'] : 0.0;
            $height = isset($good['height']) ? (float) $good['height'] : 0.0;
            $quantity = (float) $good['quantity'];
            $type = $good['type'];
            
            // Calculate volume based on selected type
            if ($type === 'volume') {
                $ratioCost = (float) ($expedition->route->ratio_cost ?? 1);
                $calculatedVolume = ($height * $width * $length) / ($ratioCost ?: 1);
                $finalVolume = $calculatedVolume;
            } else { // quantity
                $finalVolume = $quantity;
            }
            
            $expeditionGoods->goodDetails()->create([
                'name' => $good['name'],
                'quantity' => $good['quantity'],
                'unit' => $good['unit'],
                'length' => $length ?: null,
                'width' => $width ?: null,
                'height' => $height ?: null,
                'remark' => $good['remark'] ?? null,
                'type' => $type,
                'total_volume' => $finalVolume,
            ]);

            $totalVolume += $finalVolume;
        }

        // Keep dimension_total in sync with calculated total volume
        $expeditionGoods->update([
            'dimension_total' => $totalVolume,
        ]);

        // Optionally update sales_amount on the related cost record
        if (array_key_exists('sales_amount', $validated) && $validated['sales_amount'] !== null) {
            if ($expedition->expedition_type === 'vendor') {
                if ($expedition->vendorCosts) {
                    $expedition->vendorCosts()->update(['sales_amount' => $validated['sales_amount']]);
                } else {
                    $expedition->vendorCosts()->create([
                        'sales_amount' => $validated['sales_amount'],
                    ]);
                }
            } elseif ($expedition->expedition_type === 'fleet') {
                if ($expedition->fleetCosts) {
                    $expedition->fleetCosts()->update(['sales_amount' => $validated['sales_amount']]);
                } else {
                    $expedition->fleetCosts()->create([
                        'sales_amount' => $validated['sales_amount'],
                    ]);
                }
            }
        }

        return redirect()->route('expeditions.goods.show', $expedition)
            ->with('success', 'Goods updated successfully!');
    }

    /**
     * Remove the specified expedition.
     */
    public function destroy(Expedition $expedition)
    {
        // Delete associated cost records first
        $expedition->fleetCosts()->delete();
        $expedition->vendorCosts()->delete();
        
        // Delete the expedition
        $expedition->delete();

        return redirect()->route('expeditions.index')
            ->with('success', 'Expedition deleted successfully!');
    }

    /**
     * Store a document for the expedition.
     */
    public function storeDocument(Request $request, Expedition $expedition)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'document' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png,txt|max:10240', // 10MB max
        ]);

        // Store the file
        $file = $request->file('document');
        $filename = time() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('expedition_documents', $filename, 'public');

        // Create the document record
        $expedition->documents()->create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'path' => $path,
        ]);

        return back()->with('success', 'Document uploaded successfully!');
    }

    /**
     * Download a document.
     */
    public function downloadDocument(Expedition $expedition, $documentId)
    {
        $document = $expedition->documents()->findOrFail($documentId);
        $filePath = storage_path('app/public/' . $document->path);
        
        if (!file_exists($filePath)) {
            abort(404, 'File not found');
        }

        return response()->download($filePath, $document->title);
    }

    /**
     * Delete a document.
     */
    public function deleteDocument(Expedition $expedition, $documentId)
    {
        $document = $expedition->documents()->findOrFail($documentId);
        
        // Delete the file from storage
        $filePath = storage_path('app/public/' . $document->path);
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Delete the database record
        $document->delete();

        return back()->with('success', 'Document deleted successfully!');
    }
}
