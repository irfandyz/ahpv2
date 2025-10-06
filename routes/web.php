<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('home');

Route::get('dashboard', [App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

// Test route for year filtering
Route::get('test-year-filter', [App\Http\Controllers\DashboardController::class, 'testYearFilter'])
    ->middleware(['auth'])
    ->name('test.year.filter');

// Analytics Routes
Route::prefix('analytics')->middleware(['auth'])->group(function () {
    Route::get('/', [App\Http\Controllers\AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/cost-vs-sales', [App\Http\Controllers\AnalyticsController::class, 'getCostVsSales'])->name('analytics.cost-vs-sales');
    Route::get('/vendor-fleet-comparison', [App\Http\Controllers\AnalyticsController::class, 'getVendorFleetComparison'])->name('analytics.vendor-fleet-comparison');
    Route::get('/customer-sales-ranking', [App\Http\Controllers\AnalyticsController::class, 'getCustomerSalesRanking'])->name('analytics.customer-sales-ranking');
    Route::get('/trend-data', [App\Http\Controllers\AnalyticsController::class, 'getTrendData'])->name('analytics.trend-data');
});

// Temporary test route for debugging dashboard
Route::get('/test-dashboard', function () {
    $controller = new App\Http\Controllers\DashboardController();
    $reflection = new ReflectionClass($controller);
    $method = $reflection->getMethod('index');
    $method->setAccessible(true);
    
    try {
        $response = $method->invoke($controller);
        
        // Extract data from Inertia response using reflection
        $reflectionResponse = new ReflectionClass($response);
        $props = $reflectionResponse->getProperty('props');
        $props->setAccessible(true);
        $data = $props->getValue($response);
        
        return response()->json([
            'success' => true,
            'response_type' => get_class($response),
            'data' => $data
        ]);
    } catch (Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
});

// Test route for getKPIs method directly
Route::get('/test-kpis', function () {
    try {
        $controller = new App\Http\Controllers\DashboardController();
        $reflection = new ReflectionClass($controller);
        $method = $reflection->getMethod('getKPIs');
        $method->setAccessible(true);
        
        $kpis = $method->invoke($controller, 8, 2025);
        
        return response()->json([
            'success' => true,
            'kpis' => $kpis,
            'test_info' => [
                'month' => 8,
                'year' => 2025,
                'total_expeditions_db' => App\Models\Expedition::whereYear('created_at', 2025)->count(),
                'fleet_revenue_db' => App\Models\Expedition::select('expeditions.id')
                    ->whereMonth('expeditions.created_at', 8)
                    ->whereYear('expeditions.created_at', 2025)
                    ->where('expedition_type', 'fleet')
                    ->join('expedition_cost_fleets', 'expeditions.id', '=', 'expedition_cost_fleets.expedition_id')
                    ->sum('expedition_cost_fleets.sales_amount'),
                'vendor_revenue_db' => App\Models\Expedition::select('expeditions.id')
                    ->whereMonth('expeditions.created_at', 8)
                    ->whereYear('expeditions.created_at', 2025)
                    ->where('expedition_type', 'vendor')
                    ->join('expedition_cost_vendors', 'expeditions.id', '=', 'expedition_cost_vendors.expedition_id')
                    ->sum('expedition_cost_vendors.sales_amount')
            ]
        ]);
    } catch (Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
});

// Debug route for dashboard data
Route::get('/debug-dashboard', function () {
    $controller = new App\Http\Controllers\DashboardController();
    $reflection = new ReflectionClass($controller);
    
    // Test getAvailableDataPeriod
    $method = $reflection->getMethod('getAvailableDataPeriod');
    $method->setAccessible(true);
    $dataInfo = $method->invoke($controller);
    
    // Test getKPIs
    $method = $reflection->getMethod('getKPIs');
    $method->setAccessible(true);
    $kpis = $method->invoke($controller, $dataInfo['month'], $dataInfo['year']);
    
    // Test getExpeditionStatus
    $method = $reflection->getMethod('getExpeditionStatus');
    $method->setAccessible(true);
    $expeditionStatus = $method->invoke($controller);
    
    return response()->json([
        'debug_info' => [
            'data_month' => $dataInfo['month'],
            'data_year' => $dataInfo['year'],
            'current_month' => now()->month,
            'current_year' => now()->year,
        ],
        'kpis' => $kpis,
        'expeditionStatus' => $expeditionStatus,
        'database_counts' => [
            'expeditions' => App\Models\Expedition::count(),
            'fleet_costs' => App\Models\ExpeditionCostFleet::count(),
            'vendor_costs' => App\Models\ExpeditionCostVendor::count(),
        ]
    ]);
});

// Master Data Routes
Route::middleware(['auth'])->group(function () {
    // Vendors
    Route::resource('vendors', App\Http\Controllers\VendorController::class);
    
    // Industry Sectors
    Route::resource('industry-sectors', App\Http\Controllers\IndustrySectorController::class);
    
    // Routes
    Route::resource('routes', App\Http\Controllers\RouteController::class)->except(['show']);
    
    // Fleet Types
    Route::resource('fleet-types', App\Http\Controllers\FleetTypeController::class)->except(['show']);
    
    // Drivers
    Route::resource('drivers', App\Http\Controllers\DriverController::class);
    
    // Customers
    Route::resource('customers', App\Http\Controllers\CustomerController::class);
    
    // Consignees
    Route::resource('consignees', App\Http\Controllers\ConsigneeController::class);
    
    // Shippings
    Route::resource('fleets', App\Http\Controllers\FleetController::class);
    
    // Expeditions
    Route::get('expeditions/{expedition}/print-shipping-instruction', [App\Http\Controllers\ExpeditionController::class, 'printShippingInstruction'])
        ->name('expeditions.print-shipping-instruction');
    
    Route::get('expeditions/{expedition}/print-consignment-note', [App\Http\Controllers\ExpeditionController::class, 'printConsignmentNote'])
        ->name('expeditions.print-consignment-note');
    Route::get('expeditions/{expedition}/print-dispatch-receive', [App\Http\Controllers\ExpeditionController::class, 'printDispatchReceive'])
        ->name('expeditions.print-dispatch-receive');
    Route::get('expeditions/report', [App\Http\Controllers\ExpeditionController::class, 'report'])
        ->name('expeditions.report');
    
    // Expedition Goods
    Route::get('expeditions/{expedition}/goods', [App\Http\Controllers\ExpeditionController::class, 'showGoods'])
        ->name('expeditions.goods.show');
    Route::get('expeditions/{expedition}/goods/create', [App\Http\Controllers\ExpeditionController::class, 'createGoods'])
        ->name('expeditions.goods.create');
    Route::get('expeditions/{expedition}/goods/edit', [App\Http\Controllers\ExpeditionController::class, 'editGoods'])
        ->name('expeditions.goods.edit');
    Route::post('expeditions/{expedition}/goods', [App\Http\Controllers\ExpeditionController::class, 'storeGoods'])
        ->name('expeditions.goods.store');
    Route::put('expeditions/{expedition}/goods', [App\Http\Controllers\ExpeditionController::class, 'updateGoods'])
        ->name('expeditions.goods.update');
    
    Route::resource('expeditions', App\Http\Controllers\ExpeditionController::class);

// Update expedition status
Route::patch('expeditions/{expedition}/status', [App\Http\Controllers\ExpeditionController::class, 'updateStatus'])
    ->name('expeditions.update-status');

// Expedition charges
Route::post('expeditions/{expedition}/charges', [App\Http\Controllers\ExpeditionController::class, 'addCharge'])
    ->name('expeditions.charges.add');
Route::put('expeditions/{expedition}/charges/{charge}', [App\Http\Controllers\ExpeditionController::class, 'updateCharge'])
    ->name('expeditions.charges.update');
Route::delete('expeditions/{expedition}/charges/{charge}', [App\Http\Controllers\ExpeditionController::class, 'deleteCharge'])
    ->name('expeditions.charges.delete');

// Expedition documents
Route::post('expeditions/{expedition}/documents', [App\Http\Controllers\ExpeditionController::class, 'storeDocument'])
    ->name('expeditions.documents.store');
Route::get('expeditions/{expedition}/documents/{document}/download', [App\Http\Controllers\ExpeditionController::class, 'downloadDocument'])
    ->name('expeditions.documents.download');
Route::delete('expeditions/{expedition}/documents/{document}', [App\Http\Controllers\ExpeditionController::class, 'deleteDocument'])
    ->name('expeditions.documents.delete');

// Terminology routes
Route::resource('terminology', App\Http\Controllers\TerminologyController::class);
Route::get('terminology/search', [App\Http\Controllers\TerminologyController::class, 'search'])->name('terminology.search');

// Gallery/Experiences routes
Route::resource('experiences', App\Http\Controllers\ExperienceController::class);
Route::delete('experience-files/{file}', [App\Http\Controllers\ExperienceController::class, 'deleteFile'])
    ->name('experience-files.delete');

// News routes
Route::resource('news', App\Http\Controllers\NewsController::class);
Route::delete('news-files/{file}', [App\Http\Controllers\NewsController::class, 'deleteFile'])
    ->name('news-files.delete');
Route::get('news-files/{file}/download', [App\Http\Controllers\NewsController::class, 'downloadFile'])
    ->name('news-files.download');
Route::patch('news/{news}/toggle-featured', [App\Http\Controllers\NewsController::class, 'toggleFeatured'])
    ->name('news.toggle-featured');
Route::patch('news/{news}/toggle-status', [App\Http\Controllers\NewsController::class, 'toggleStatus'])
    ->name('news.toggle-status');

});


require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
