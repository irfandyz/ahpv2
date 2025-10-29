<?php

namespace App\Http\Controllers;

use App\Models\PriceListVendor;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
// No additional import needed - using native PHP functions
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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

    /**
     * Preview import data from Excel file.
     */
    public function previewImport(Request $request, Vendor $vendor)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv,txt|max:10240', // 10MB max
        ]);

        try {
            $file = $request->file('file');
            
            if (!$file || !$file->isValid()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Invalid file uploaded.',
                ], 400);
            }
            
            // Read file (CSV or Excel)
            $filename = $file->getPathname();
            $extension = $file->getClientOriginalExtension();
            
            $rows = [];
            
            if (in_array(strtolower($extension), ['csv', 'txt'])) { 
                // Read CSV file
                if (($handle = fopen($filename, 'r')) !== false) {
                    // Skip BOM if present
                    $firstLine = fgets($handle);
                    if (substr($firstLine, 0, 3) === "\xef\xbb\xbf") {
                        $firstLine = substr($firstLine, 3);
                    }
                    
                    // Parse header
                    $headers = str_getcsv($firstLine);
                    
                    // Parse data rows
                    while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                        if (count($data) > 0 && !empty(array_filter($data))) {
                            $rows[] = $data;
                        }
                    }
                    fclose($handle);
                    
                    // Add headers as first row
                    array_unshift($rows, $headers);
                }
            } else {
                // For Excel files, try to read as CSV (Excel can export to CSV)
                // This is a simple approach without external library
                return response()->json([
                    'success' => false,
                    'error' => 'Please convert your Excel file to CSV format and try again. You can do this by opening the file in Excel and saving as CSV.',
                ], 400);
            }
            
            if (empty($rows)) {
                return response()->json([
                    'success' => false,
                    'error' => 'File is empty or invalid.',
                ], 400);
            }
            
            Log::info('Total rows read: ' . count($rows));

            $previewData = [];
            $errors = [];
            
            // Skip first row (header)
            $headers = array_shift($rows); // Remove header row
            
            // Clean headers - remove any whitespace
            $headers = array_map('trim', $headers);
            
            Log::info('Headers: ' . json_encode($headers));
            Log::info('Total data rows after removing header: ' . count($rows));
            
            if (!empty($rows)) {
                Log::info('First data row: ' . json_encode($rows[0]));
            }

            foreach ($rows as $index => $rowArray) {
                try {
                    // Skip empty rows
                    if (!is_array($rowArray) || empty(array_filter($rowArray))) {
                        continue;
                    }
                    
                    // Convert array to associative array using headers
                    if (!is_array($headers)) {
                        $errors[] = "Row " . ($index + 2) . ": Invalid headers";
                        continue;
                    }
                    
                    // Pad rowArray if it has fewer elements than headers
                    while (count($rowArray) < count($headers)) {
                        $rowArray[] = '';
                    }
                    
                    $row = array_combine($headers, $rowArray);
                    
                    if ($row === false) {
                        $errors[] = "Row " . ($index + 2) . ": Header and data count mismatch. Headers: " . count($headers) . ", Data: " . count($rowArray);
                        continue;
                    }
                    
                    // Validate required fields (trimmed)
                    if (empty(trim($row['origin'] ?? '')) || empty(trim($row['destination'] ?? ''))) {
                        $errors[] = "Row " . ($index + 2) . ": Missing origin or destination";
                        continue;
                    }

                    $previewData[] = [
                        'origin' => $row['origin'],
                        'destination' => $row['destination'],
                        'price_per_kg' => (int) ($row['price_per_kg'] ?? 0),
                        'price_per_unit' => (int) ($row['price_per_unit'] ?? 0),
                        'unit_type' => $row['unit_type'] ?? '',
                        'min_weight_kg' => (int) ($row['min_weight_kg'] ?? 0),
                        'description' => $row['description'] ?? null,
                    ];
                } catch (\Exception $e) {
                    $errors[] = "Row " . ($index + 2) . ": " . $e->getMessage();
                    Log::error('Row processing error: ' . $e->getMessage());
                }
            }

            // Return detailed response for debugging
            return response()->json([
                'success' => true,
                'data' => $previewData,
                'errors' => $errors,
                'total_rows' => count($rows),
                'valid_rows' => count($previewData),
                'debug' => [
                    'total_rows_processed' => count($rows),
                    'first_row' => $rows[0] ?? null,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Price list import preview failed: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'error' => 'Failed to read file: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Import price lists from Excel file.
     */
    public function import(Request $request, Vendor $vendor)
    {
        try {
            // Get data from request
            $data = $request->input('import_data');
            
            // Check if data is a JSON string
            if (is_string($data)) {
                $data = json_decode($data, true);
            }
            
            if (!is_array($data)) {
                Log::error('Invalid data format: ' . gettype($data) . '. Raw: ' . json_encode($request->all()));
                return redirect()->route('vendors.show', $vendor)
                    ->with('error', 'Invalid data format. Please try again.');
            }
            
            // Validate data structure
            foreach ($data as $index => $row) {
                if (empty($row['origin']) || empty($row['destination'])) {
                    Log::error("Row $index missing origin or destination");
                    return redirect()->route('vendors.show', $vendor)
                        ->with('error', "Row " . ($index + 1) . " is missing required fields (origin or destination).");
                }
            }
            
            // Log received data
            Log::info('Importing data for vendor: ' . $vendor->id, ['data_count' => count($data)]);
            
            $imported = 0;
            $errors = [];

            DB::beginTransaction();

            foreach ($data as $index => $row) {
                try {
                    // Log each row being processed
                    Log::info("Processing row $index", ['row' => $row]);
                    
                    // Create price list
                    $priceList = $vendor->priceLists()->create([
                        'origin' => $row['origin'],
                        'destination' => $row['destination'],
                        'price_per_kg' => (int) $row['price_per_kg'],
                        'price_per_unit' => (int) $row['price_per_unit'],
                        'unit_type' => $row['unit_type'],
                        'min_weight_kg' => (int) $row['min_weight_kg'],
                        'description' => $row['description'] ?? null,
                    ]);

                    Log::info("Created price list", ['id' => $priceList->id]);
                    $imported++;
                } catch (\Exception $e) {
                    $errors[] = "Error importing row: " . $e->getMessage();
                    Log::error('Price list import error: ' . $e->getMessage());
                    Log::error('Failed row data: ' . json_encode($row));
                }
            }
            
            Log::info("Finished importing. Imported: $imported, Errors: " . count($errors));

            DB::commit();

            if (!empty($errors)) {
                return redirect()->route('vendors.show', $vendor)
                    ->with('warning', "Imported {$imported} price lists. Some errors occurred: " . implode(', ', $errors));
            }

            return redirect()->route('vendors.show', $vendor)
                ->with('success', "Successfully imported {$imported} price lists.");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Price list import failed: ' . $e->getMessage());

            return redirect()->route('vendors.show', $vendor)
                ->with('error', 'Failed to import price lists. Please try again.');
        }
    }
}
