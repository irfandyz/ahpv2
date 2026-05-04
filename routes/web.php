<?php

use Illuminate\Support\Facades\Route;

Route::get('/', [App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('home');

Route::get('dashboard', [App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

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

// Orders Routes - View Access (developer, superadmin, operator, finance)
Route::middleware(['auth', 'order.view'])->group(function () {
    Route::get('orders/export', [App\Http\Controllers\OrderController::class, 'export'])->name('orders.export');
    Route::get('orders', [App\Http\Controllers\OrderController::class, 'index'])->name('orders.index');
});

// Orders Routes - CRUD Access (only developer, operator, manager_operation)
Route::middleware(['auth', 'order.crud'])->group(function () {
    Route::post('orders', [App\Http\Controllers\OrderController::class, 'store'])->name('orders.store');
    Route::get('orders/create', [App\Http\Controllers\OrderController::class, 'create'])->name('orders.create');
    Route::get('api/orders/generate-order-number', [App\Http\Controllers\OrderController::class, 'generateOrderNumber'])->name('api.orders.generate-order-number');
    Route::get('orders/{order}/edit', [App\Http\Controllers\OrderController::class, 'edit'])->name('orders.edit');
    Route::put('orders/{order}', [App\Http\Controllers\OrderController::class, 'update'])->name('orders.update');
    Route::delete('orders/{order}', [App\Http\Controllers\OrderController::class, 'destroy'])->name('orders.destroy');
    Route::patch('orders/{order}/forward', [App\Http\Controllers\OrderController::class, 'forward'])->name('orders.forward');
    Route::patch('orders/{order}/complete', [App\Http\Controllers\OrderController::class, 'complete'])->name('orders.complete');
    Route::patch('orders/{order}/cancel', [App\Http\Controllers\OrderController::class, 'cancel'])->name('orders.cancel');
});

// Orders Routes - Show Access (developer, superadmin, operator, finance)
Route::middleware(['auth', 'order.view'])->group(function () {
    Route::get('orders/{order}', [App\Http\Controllers\OrderController::class, 'show'])->name('orders.show');
});

// Invoice Routes - Access (only finance, developer)
Route::middleware(['auth', 'invoice.access'])->group(function () {
    Route::get('invoices', [App\Http\Controllers\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/create-step1', [App\Http\Controllers\InvoiceController::class, 'createStep1'])->name('invoices.create-step1');
    Route::get('invoices/create-step2', [App\Http\Controllers\InvoiceController::class, 'createStep2'])->name('invoices.create-step2');
    Route::get('invoices/create-step3', [App\Http\Controllers\InvoiceController::class, 'createStep3'])->name('invoices.create-step3');
    Route::post('invoices/preview', [App\Http\Controllers\InvoiceController::class, 'preview'])->name('invoices.preview');
    Route::post('invoices', [App\Http\Controllers\InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('invoices/{invoice}/print', [App\Http\Controllers\InvoiceController::class, 'print'])->name('invoices.print');
    Route::get('invoices/{invoice}', [App\Http\Controllers\InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('invoices/{invoice}/payments', [App\Http\Controllers\InvoiceController::class, 'storePayment'])->name('invoices.store-payment');
    Route::post('invoices/{invoice}/payments/{invoice_debit}', [App\Http\Controllers\InvoiceController::class, 'updatePayment'])->name('invoices.update-payment');
    Route::delete('invoices/{invoice}/payments/{invoice_debit}', [App\Http\Controllers\InvoiceController::class, 'deletePayment'])->name('invoices.delete-payment');
    Route::delete('invoices/{invoice}', [App\Http\Controllers\InvoiceController::class, 'destroy'])->name('invoices.destroy');
});

// Reports (finance, developer)
Route::middleware(['auth', 'invoice.access'])->group(function () {
    Route::get('reports/profit-loss', [App\Http\Controllers\ProfitLossReportController::class, 'index'])->name('reports.profit-loss');
    Route::get('reports/profit-loss/export-excel', [App\Http\Controllers\ProfitLossReportController::class, 'exportExcel'])->name('reports.profit-loss.export-excel');
    Route::get('reports/profit-loss/export-pdf', [App\Http\Controllers\ProfitLossReportController::class, 'exportPdf'])->name('reports.profit-loss.export-pdf');

    Route::get('imports/logistics', [App\Http\Controllers\LogisticsExcelImportController::class, 'index'])->name('imports.logistics.index');
    Route::post('imports/logistics', [App\Http\Controllers\LogisticsExcelImportController::class, 'import'])->name('imports.logistics.import');
    Route::post('imports/logistics/vendors', [App\Http\Controllers\LogisticsExcelImportController::class, 'importVendors'])->name('imports.logistics.import-vendors');
});

// Master Data Routes - CRUD Access (developer, operator, sales, manager_operation)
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

// Price List AHP Routes - CRUD Access (developer, operator, sales, manager_operation)
Route::middleware(['auth', 'price-list.access'])->group(function () {
    Route::post('price-lists', [App\Http\Controllers\PriceListController::class, 'store'])->name('price-lists.store');
    Route::get('price-lists/{priceList}/edit', [App\Http\Controllers\PriceListController::class, 'edit'])->name('price-lists.edit');
    Route::put('price-lists/{priceList}', [App\Http\Controllers\PriceListController::class, 'update'])->name('price-lists.update');
    Route::delete('price-lists/{priceList}', [App\Http\Controllers\PriceListController::class, 'destroy'])->name('price-lists.destroy');
});

// Price List AHP Routes - View Access (developer, operator, finance, sales, manager_operation)
Route::middleware(['auth', 'price-list.view'])->group(function () {
    Route::get('price-lists', [App\Http\Controllers\PriceListController::class, 'index'])->name('price-lists.index');
    Route::get('price-lists/{priceList}', [App\Http\Controllers\PriceListController::class, 'show'])->name('price-lists.show');
});

// Price List Vendor API Routes - Access for all authenticated users
Route::middleware(['auth'])->group(function () {
    Route::post('api/vendors/{vendor}/price-lists', [App\Http\Controllers\PriceListVendorController::class, 'store'])->name('api.vendors.price-lists.store');
    Route::post('api/vendors/{vendor}/price-lists/preview-import', [App\Http\Controllers\PriceListVendorController::class, 'previewImport'])->name('api.vendors.price-lists.preview-import');
    Route::post('api/vendors/{vendor}/price-lists/import', [App\Http\Controllers\PriceListVendorController::class, 'import'])->name('api.vendors.price-lists.import');
    Route::put('api/price-list-vendors/{priceListVendor}', [App\Http\Controllers\PriceListVendorController::class, 'update'])->name('api.price-list-vendors.update');
    Route::delete('api/price-list-vendors/{priceListVendor}', [App\Http\Controllers\PriceListVendorController::class, 'destroy'])->name('api.price-list-vendors.destroy');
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

// Vendor Order Credits Routes - Access (finance, developer)
Route::middleware(['auth', 'vendor-order-credit.finance'])->group(function () {
    Route::get('vendor-order-credits/create', [App\Http\Controllers\VendorOrderCreditController::class, 'create'])->name('vendor-order-credits.create');
    Route::get('vendor-order-credits', [App\Http\Controllers\VendorOrderCreditController::class, 'index'])->name('vendor-order-credits.index');
    Route::post('vendor-order-credits', [App\Http\Controllers\VendorOrderCreditController::class, 'store'])->name('vendor-order-credits.store');
    Route::get('vendor-order-credits/{vendor_order_credit}', [App\Http\Controllers\VendorOrderCreditController::class, 'show'])->name('vendor-order-credits.show');
    Route::post('vendor-order-credits/{vendor_order_credit}/payment-proposals', [App\Http\Controllers\VendorOrderCreditController::class, 'storePaymentProposal'])->name('vendor-order-credits.store-payment-proposal');
    Route::post('vendor-order-credits/{vendor_order_credit}/payment-proposals/{vendor_order_credit_detail}', [App\Http\Controllers\VendorOrderCreditController::class, 'updatePaymentProposal'])->name('vendor-order-credits.update-payment-proposal');
    Route::delete('vendor-order-credits/{vendor_order_credit}/payment-proposals/{vendor_order_credit_detail}', [App\Http\Controllers\VendorOrderCreditController::class, 'deletePaymentProposal'])->name('vendor-order-credits.delete-payment-proposal');
    Route::post('vendor-order-credits/{vendor_order_credit}/payment-proposals/{vendor_order_credit_detail}/approve', [App\Http\Controllers\VendorOrderCreditController::class, 'approvePayment'])->name('vendor-order-credits.approve-payment');
});

// Overhead Management Routes - Access (finance, developer)
Route::middleware(['auth', 'overhead.access'])->group(function () {
    Route::get('overheads/analytics', [App\Http\Controllers\OverheadController::class, 'analytics'])->name('overheads.analytics');
    Route::get('overheads/data', [App\Http\Controllers\OverheadController::class, 'index'])->name('overheads.data');
    Route::post('overheads', [App\Http\Controllers\OverheadController::class, 'store'])->name('overheads.store');
    Route::post('overheads/{overhead}', [App\Http\Controllers\OverheadController::class, 'update'])->name('overheads.update');
    Route::delete('overheads/{overhead}', [App\Http\Controllers\OverheadController::class, 'destroy'])->name('overheads.destroy');

    Route::get('overhead-categories', [App\Http\Controllers\OverheadCategoryController::class, 'index'])->name('overhead-categories.index');
    Route::post('overhead-categories', [App\Http\Controllers\OverheadCategoryController::class, 'store'])->name('overhead-categories.store');
    Route::put('overhead-categories/{overheadCategory}', [App\Http\Controllers\OverheadCategoryController::class, 'update'])->name('overhead-categories.update');
    Route::delete('overhead-categories/{overheadCategory}', [App\Http\Controllers\OverheadCategoryController::class, 'destroy'])->name('overhead-categories.destroy');

    Route::get('employees', [App\Http\Controllers\EmployeeController::class, 'index'])->name('employees.index');
    Route::post('employees', [App\Http\Controllers\EmployeeController::class, 'store'])->name('employees.store');
    Route::put('employees/{employee}', [App\Http\Controllers\EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('employees/{employee}', [App\Http\Controllers\EmployeeController::class, 'destroy'])->name('employees.destroy');

    Route::post('employees/positions', [App\Http\Controllers\EmployeeController::class, 'storePosition'])->name('employees.positions.store');
    Route::put('employees/positions/{position}', [App\Http\Controllers\EmployeeController::class, 'updatePosition'])->name('employees.positions.update');
    Route::delete('employees/positions/{position}', [App\Http\Controllers\EmployeeController::class, 'destroyPosition'])->name('employees.positions.destroy');

    Route::get('payrolls', [App\Http\Controllers\PayrollController::class, 'index'])->name('payrolls.index');
    Route::post('payrolls/generate', [App\Http\Controllers\PayrollController::class, 'generate'])->name('payrolls.generate');
    Route::put('payrolls/{payroll}', [App\Http\Controllers\PayrollController::class, 'update'])->name('payrolls.update');
    Route::delete('payrolls/{payroll}', [App\Http\Controllers\PayrollController::class, 'destroy'])->name('payrolls.destroy');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
