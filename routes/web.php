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



// Master Data Routes - View Access (all roles with masterdata.access)
Route::middleware(['auth', 'masterdata.access'])->group(function () {
    // Vendors - View only
    Route::get('vendors', [App\Http\Controllers\VendorController::class, 'index'])->name('vendors.index');
    
    // Industry Sectors - View only
    Route::get('industry-sectors', [App\Http\Controllers\IndustrySectorController::class, 'index'])->name('industry-sectors.index');
    
    
    // Fleet Types - View only
    Route::get('fleet-types', [App\Http\Controllers\FleetTypeController::class, 'index'])->name('fleet-types.index');
    
    // Drivers - View only
    Route::get('drivers', [App\Http\Controllers\DriverController::class, 'index'])->name('drivers.index');
    
    // Customers - View only
    Route::get('customers', [App\Http\Controllers\CustomerController::class, 'index'])->name('customers.index');
    
    // Consignees - View only
    Route::get('consignees', [App\Http\Controllers\ConsigneeController::class, 'index'])->name('consignees.index');
    
    // Fleets - View only
    Route::get('fleets', [App\Http\Controllers\FleetController::class, 'index'])->name('fleets.index');
});

// Orders Routes - CRUD Access (only developer, superadmin, operator)
Route::middleware(['auth', 'masterdata.crud'])->group(function () {
    Route::resource('orders', App\Http\Controllers\OrderController::class);
    Route::patch('orders/{order}/forward', [App\Http\Controllers\OrderController::class, 'forward'])->name('orders.forward');
    Route::patch('orders/{order}/complete', [App\Http\Controllers\OrderController::class, 'complete'])->name('orders.complete');
    Route::patch('orders/{order}/cancel', [App\Http\Controllers\OrderController::class, 'cancel'])->name('orders.cancel');
});

// Invoice Routes - Access (only finance, developer)
Route::middleware(['auth', 'invoice.access'])->group(function () {
    Route::get('invoices', [App\Http\Controllers\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/create-step1', [App\Http\Controllers\InvoiceController::class, 'createStep1'])->name('invoices.create-step1');
    Route::get('invoices/create-step2', [App\Http\Controllers\InvoiceController::class, 'createStep2'])->name('invoices.create-step2');
    Route::get('invoices/create-step3', [App\Http\Controllers\InvoiceController::class, 'createStep3'])->name('invoices.create-step3');
    Route::post('invoices/preview', [App\Http\Controllers\InvoiceController::class, 'preview'])->name('invoices.preview');
    Route::post('invoices', [App\Http\Controllers\InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('invoices/{invoice}', [App\Http\Controllers\InvoiceController::class, 'show'])->name('invoices.show');
    Route::delete('invoices/{invoice}', [App\Http\Controllers\InvoiceController::class, 'destroy'])->name('invoices.destroy');
});

// Master Data Routes - CRUD Access (only developer, superadmin, operator)
Route::middleware(['auth', 'masterdata.crud'])->group(function () {
    // Vendors - CRUD operations
    Route::get('vendors/create', [App\Http\Controllers\VendorController::class, 'create'])->name('vendors.create');
    Route::post('vendors', [App\Http\Controllers\VendorController::class, 'store'])->name('vendors.store');
    Route::get('vendors/{vendor}/edit', [App\Http\Controllers\VendorController::class, 'edit'])->name('vendors.edit');
    Route::put('vendors/{vendor}', [App\Http\Controllers\VendorController::class, 'update'])->name('vendors.update');
    Route::delete('vendors/{vendor}', [App\Http\Controllers\VendorController::class, 'destroy'])->name('vendors.destroy');
    
    // Industry Sectors - CRUD operations
    Route::get('industry-sectors/create', [App\Http\Controllers\IndustrySectorController::class, 'create'])->name('industry-sectors.create');
    Route::post('industry-sectors', [App\Http\Controllers\IndustrySectorController::class, 'store'])->name('industry-sectors.store');
    Route::get('industry-sectors/{industry_sector}/edit', [App\Http\Controllers\IndustrySectorController::class, 'edit'])->name('industry-sectors.edit');
    Route::put('industry-sectors/{industry_sector}', [App\Http\Controllers\IndustrySectorController::class, 'update'])->name('industry-sectors.update');
    Route::delete('industry-sectors/{industry_sector}', [App\Http\Controllers\IndustrySectorController::class, 'destroy'])->name('industry-sectors.destroy');
    
    
    // Fleet Types - CRUD operations
    Route::get('fleet-types/create', [App\Http\Controllers\FleetTypeController::class, 'create'])->name('fleet-types.create');
    Route::post('fleet-types', [App\Http\Controllers\FleetTypeController::class, 'store'])->name('fleet-types.store');
    Route::get('fleet-types/{fleet_type}/edit', [App\Http\Controllers\FleetTypeController::class, 'edit'])->name('fleet-types.edit');
    Route::put('fleet-types/{fleet_type}', [App\Http\Controllers\FleetTypeController::class, 'update'])->name('fleet-types.update');
    Route::delete('fleet-types/{fleet_type}', [App\Http\Controllers\FleetTypeController::class, 'destroy'])->name('fleet-types.destroy');
    
    // Drivers - CRUD operations
    Route::get('drivers/create', [App\Http\Controllers\DriverController::class, 'create'])->name('drivers.create');
    Route::post('drivers', [App\Http\Controllers\DriverController::class, 'store'])->name('drivers.store');
    Route::get('drivers/{driver}/edit', [App\Http\Controllers\DriverController::class, 'edit'])->name('drivers.edit');
    Route::put('drivers/{driver}', [App\Http\Controllers\DriverController::class, 'update'])->name('drivers.update');
    Route::delete('drivers/{driver}', [App\Http\Controllers\DriverController::class, 'destroy'])->name('drivers.destroy');
    
    // Customers - CRUD operations
    Route::get('customers/create', [App\Http\Controllers\CustomerController::class, 'create'])->name('customers.create');
    Route::post('customers', [App\Http\Controllers\CustomerController::class, 'store'])->name('customers.store');
    Route::get('customers/{customer}/edit', [App\Http\Controllers\CustomerController::class, 'edit'])->name('customers.edit');
    Route::put('customers/{customer}', [App\Http\Controllers\CustomerController::class, 'update'])->name('customers.update');
    Route::delete('customers/{customer}', [App\Http\Controllers\CustomerController::class, 'destroy'])->name('customers.destroy');
    
    // Consignees - CRUD operations
    Route::get('consignees/create', [App\Http\Controllers\ConsigneeController::class, 'create'])->name('consignees.create');
    Route::post('consignees', [App\Http\Controllers\ConsigneeController::class, 'store'])->name('consignees.store');
    Route::get('consignees/{consignee}/edit', [App\Http\Controllers\ConsigneeController::class, 'edit'])->name('consignees.edit');
    Route::put('consignees/{consignee}', [App\Http\Controllers\ConsigneeController::class, 'update'])->name('consignees.update');
    Route::delete('consignees/{consignee}', [App\Http\Controllers\ConsigneeController::class, 'destroy'])->name('consignees.destroy');
    
    // Fleets - CRUD operations
    Route::get('fleets/create', [App\Http\Controllers\FleetController::class, 'create'])->name('fleets.create');
    Route::post('fleets', [App\Http\Controllers\FleetController::class, 'store'])->name('fleets.store');
    Route::get('fleets/{fleet}/edit', [App\Http\Controllers\FleetController::class, 'edit'])->name('fleets.edit');
    Route::put('fleets/{fleet}', [App\Http\Controllers\FleetController::class, 'update'])->name('fleets.update');
    Route::delete('fleets/{fleet}', [App\Http\Controllers\FleetController::class, 'destroy'])->name('fleets.destroy');
    
});

// Master Data Routes - Show Access (developer, superadmin, operator, finance)
Route::middleware(['auth', 'masterdata.access'])->group(function () {
    Route::get('vendors/{vendor}', [App\Http\Controllers\VendorController::class, 'show'])->name('vendors.show');
    Route::get('industry-sectors/{industry_sector}', [App\Http\Controllers\IndustrySectorController::class, 'show'])->name('industry-sectors.show');
    Route::get('fleet-types/{fleet_type}', [App\Http\Controllers\FleetTypeController::class, 'show'])->name('fleet-types.show');
    Route::get('drivers/{driver}', [App\Http\Controllers\DriverController::class, 'show'])->name('drivers.show');
    Route::get('customers/{customer}', [App\Http\Controllers\CustomerController::class, 'show'])->name('customers.show');
    Route::get('consignees/{consignee}', [App\Http\Controllers\ConsigneeController::class, 'show'])->name('consignees.show');
    Route::get('fleets/{fleet}', [App\Http\Controllers\FleetController::class, 'show'])->name('fleets.show');
});


// Terminology routes - All authenticated users can view, only superadmin can manage
Route::middleware(['auth'])->group(function () {
    Route::get('terminology', [App\Http\Controllers\TerminologyController::class, 'index'])->name('terminology.index');
Route::get('terminology/search', [App\Http\Controllers\TerminologyController::class, 'search'])->name('terminology.search');
});

Route::middleware(['auth', 'content.management'])->group(function () {
    Route::get('terminology/create', [App\Http\Controllers\TerminologyController::class, 'create'])->name('terminology.create');
    Route::post('terminology', [App\Http\Controllers\TerminologyController::class, 'store'])->name('terminology.store');
    Route::get('terminology/{terminology}/edit', [App\Http\Controllers\TerminologyController::class, 'edit'])->name('terminology.edit');
    Route::put('terminology/{terminology}', [App\Http\Controllers\TerminologyController::class, 'update'])->name('terminology.update');
    Route::delete('terminology/{terminology}', [App\Http\Controllers\TerminologyController::class, 'destroy'])->name('terminology.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::get('terminology/{terminology}', [App\Http\Controllers\TerminologyController::class, 'show'])->name('terminology.show');
});

// Gallery/Experiences routes - All authenticated users can view, only superadmin can manage
Route::middleware(['auth'])->group(function () {
    Route::get('experiences', [App\Http\Controllers\ExperienceController::class, 'index'])->name('experiences.index');
});

Route::middleware(['auth', 'content.management'])->group(function () {
    Route::get('experiences/create', [App\Http\Controllers\ExperienceController::class, 'create'])->name('experiences.create');
    Route::post('experiences', [App\Http\Controllers\ExperienceController::class, 'store'])->name('experiences.store');
    Route::get('experiences/{experience}/edit', [App\Http\Controllers\ExperienceController::class, 'edit'])->name('experiences.edit');
    Route::put('experiences/{experience}', [App\Http\Controllers\ExperienceController::class, 'update'])->name('experiences.update');
    Route::delete('experiences/{experience}', [App\Http\Controllers\ExperienceController::class, 'destroy'])->name('experiences.destroy');
Route::delete('experience-files/{file}', [App\Http\Controllers\ExperienceController::class, 'deleteFile'])
    ->name('experience-files.delete');
});

Route::middleware(['auth'])->group(function () {
    Route::get('experiences/{experience}', [App\Http\Controllers\ExperienceController::class, 'show'])->name('experiences.show');
});

// News routes - All authenticated users can view, only superadmin can manage
Route::middleware(['auth'])->group(function () {
    Route::get('news', [App\Http\Controllers\NewsController::class, 'index'])->name('news.index');
    Route::get('news-files/{file}/download', [App\Http\Controllers\NewsController::class, 'downloadFile'])
        ->name('news-files.download');
});

Route::middleware(['auth', 'content.management'])->group(function () {
    Route::get('news/create', [App\Http\Controllers\NewsController::class, 'create'])->name('news.create');
    Route::post('news', [App\Http\Controllers\NewsController::class, 'store'])->name('news.store');
    Route::get('news/{news}/edit', [App\Http\Controllers\NewsController::class, 'edit'])->name('news.edit');
    Route::put('news/{news}', [App\Http\Controllers\NewsController::class, 'update'])->name('news.update');
    Route::delete('news/{news}', [App\Http\Controllers\NewsController::class, 'destroy'])->name('news.destroy');
Route::delete('news-files/{file}', [App\Http\Controllers\NewsController::class, 'deleteFile'])
    ->name('news-files.delete');
Route::patch('news/{news}/toggle-featured', [App\Http\Controllers\NewsController::class, 'toggleFeatured'])
    ->name('news.toggle-featured');
Route::patch('news/{news}/toggle-status', [App\Http\Controllers\NewsController::class, 'toggleStatus'])
    ->name('news.toggle-status');
});

Route::middleware(['auth'])->group(function () {
    Route::get('news/{news}', [App\Http\Controllers\NewsController::class, 'show'])->name('news.show');
});


require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
