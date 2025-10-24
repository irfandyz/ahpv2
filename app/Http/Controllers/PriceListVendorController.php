<?php

namespace App\Http\Controllers;

use App\Models\PriceListVendor;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PriceListVendorController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Vendor $vendor)
    {
        $request->validate([
            'origin' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'price_per_kg' => 'required|integer|min:0',
            'price_per_unit' => 'required|integer|min:0',
            'unit_type' => 'required|string|max:255',
            'min_weight_kg' => 'required|integer|min:0',
            'description' => 'nullable|string|max:1000',
        ]);

        $vendor->priceLists()->create($request->all());

        return redirect()->route('vendors.show', $vendor)
            ->with('success', 'Price list created successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PriceListVendor $priceListVendor)
    {
        $request->validate([
            'origin' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'price_per_kg' => 'required|integer|min:0',
            'price_per_unit' => 'required|integer|min:0',
            'unit_type' => 'required|string|max:255',
            'min_weight_kg' => 'required|integer|min:0',
            'description' => 'nullable|string|max:1000',
        ]);

        $priceListVendor->update($request->all());

        return redirect()->route('vendors.show', $priceListVendor->vendor)
            ->with('success', 'Price list updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PriceListVendor $priceListVendor)
    {
        $vendor = $priceListVendor->vendor;
        $priceListVendor->delete();

        return redirect()->route('vendors.show', $vendor)
            ->with('success', 'Price list deleted successfully.');
    }
}
