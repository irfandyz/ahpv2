<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Driver;
use App\Models\Fleet;
use App\Models\FleetType;
use App\Models\IndustrySector;
use App\Models\Invoice;
use App\Models\InvoiceDebit;
use App\Models\Order;
use App\Models\OrderCost;
use App\Models\OrderCostDetail;
use App\Models\Vendor;
use App\Models\VendorOrderCredit;
use App\Models\VendorOrderCreditCostOrder;
use App\Models\VendorOrderCreditDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class LogisticsExcelImportController extends Controller
{
    private const VENDOR_DEFAULTS = [
        'type' => 'Perseroan Terbatas',
        'address' => '-',
        'city' => '-',
        'pic' => '-',
        'title_pic' => '-',
        'phone' => '-',
        'moda' => '-',
        'fleet' => '-',
        'area_service_coverage' => '-',
        'due_date' => 0,
    ];

    public function index(): Response
    {
        return Inertia::render('Imports/Logistics', [
            'sheets' => [
                ['value' => 'Sheet1', 'label' => 'Sheet1 (template import)'],
            ],
        ]);
    }

    public function importVendors(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|max:51200|mimes:xlsx',
            'sheet' => 'required|string',
        ]);

        $sheetName = $validated['sheet'];
        if ($sheetName !== 'Sheet1') {
            return back()->withErrors(['sheet' => 'Sync vendor hanya tersedia untuk sheet: Sheet1.']);
        }

        $path = $request->file('file')->getRealPath();
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        $sheet = $spreadsheet->getSheetByName($sheetName);
        if (! $sheet) {
            return back()->withErrors(['file' => 'Sheet tidak ditemukan di file XLSX.']);
        }

        $highestRow = $sheet->getHighestDataRow();
        $highestCol = $sheet->getHighestDataColumn();
        $headerLine = $this->detectHeaderRow($sheet, $highestCol, $highestRow);
        $headerRow = $sheet->rangeToArray("A{$headerLine}:{$highestCol}{$headerLine}", null, false, true, false)[0] ?? [];
        $headerMap = $this->buildHeaderMap($headerRow);

        $created = 0;
        $seen = 0;

        DB::transaction(function () use ($sheet, $highestRow, $highestCol, $headerMap, $headerLine, &$created, &$seen) {
            for ($row = $headerLine + 1; $row <= $highestRow; $row++) {
                $values = $sheet->rangeToArray("A{$row}:{$highestCol}{$row}", null, false, true, false)[0] ?? [];

                $vendorCandidates = array_filter([
                    $this->cellByAny($values, $headerMap, ['Nama Vendor', 'Nama Vendor 2', 'VENDOR']),
                    $this->cellByAny($values, $headerMap, ['Nama Vendor 2', 'Nama Vendor']),
                ]);

                foreach ($vendorCandidates as $name) {
                    $name = trim($name);
                    if ($name === '') {
                        continue;
                    }
                    $seen++;
                    $vendor = Vendor::query()->firstOrCreate(
                        ['company' => $name],
                        self::VENDOR_DEFAULTS
                    );
                    if ($vendor->wasRecentlyCreated) {
                        $created++;
                    }
                }
            }
        });

        return redirect()->back()->with('success', "Sync vendor selesai. Created: {$created} (from {$seen} occurrences).");
    }

    public function import(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|max:51200|mimes:xlsx',
            'sheet' => 'required|string',
        ]);

        $sheetName = $validated['sheet'];

        if ($sheetName !== 'Sheet1') {
            return back()->withErrors(['sheet' => 'Import sheet ini hanya mendukung template: Sheet1.']);
        }

        $path = $request->file('file')->getRealPath();

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        $sheet = $spreadsheet->getSheetByName($sheetName);
        if (! $sheet) {
            return back()->withErrors(['file' => 'Sheet tidak ditemukan di file XLSX.']);
        }

        $highestRow = $sheet->getHighestDataRow();
        $highestCol = $sheet->getHighestDataColumn();
        $headerLine = $this->detectHeaderRow($sheet, $highestCol, $highestRow);
        $headerRow = $sheet->rangeToArray("A{$headerLine}:{$highestCol}{$headerLine}", null, false, true, false)[0] ?? [];

        $headerMap = $this->buildHeaderMap($headerRow);

        $requiredColumns = ['Tgl Perjalanan', 'Origin', 'Destinasi', 'Rute', 'Customer', 'Pendapatan'];
        foreach ($requiredColumns as $col) {
            if (! array_key_exists($this->normalizeHeader($col), $headerMap)) {
                return back()->withErrors(['file' => "Kolom wajib '{$col}' tidak ditemukan di sheet template."]);
            }
        }

        $defaultFleetType = FleetType::query()->firstOrCreate(
            ['name' => 'Unknown'],
            ['description' => 'Auto-generated for import']
        );

        $defaultIndustry = IndustrySector::query()->firstOrCreate(
            ['name' => 'General'],
            ['description' => 'Auto-generated for import']
        );

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $sheet,
            $highestRow,
            $highestCol,
            $headerMap,
            $headerLine,
            $defaultFleetType,
            $defaultIndustry,
            &$imported,
            &$skipped
        ) {
            for ($row = $headerLine + 1; $row <= $highestRow; $row++) {
                $values = $sheet->rangeToArray("A{$row}:{$highestCol}{$row}", null, false, true, false)[0] ?? [];

                $customerName = $this->cell($values, $headerMap, 'Customer');
                $origin = $this->cell($values, $headerMap, 'Origin');
                $destination = $this->cell($values, $headerMap, 'Destinasi');
                $route = $this->cell($values, $headerMap, 'Rute');
                $sales = (int) round($this->toNumber($this->cell($values, $headerMap, 'Pendapatan', false)));

                if ($customerName === '' || $origin === '' || $destination === '' || $route === '' || $sales <= 0) {
                    $skipped++;

                    continue;
                }

                $travelDate = $this->toDate($this->cell($values, $headerMap, 'Tgl Perjalanan', false));
                $etaDate = $this->toDate($this->cell($values, $headerMap, 'ETA (tanggal)', false));

                $customer = Customer::query()->firstOrCreate(
                    ['name' => $customerName],
                    [
                        'address' => null,
                        'city' => null,
                        'phone' => null,
                        'email' => null,
                        'npwp' => null,
                        'pic_name' => null,
                        'pic_phone' => null,
                        'due_date' => 0,
                    ]
                );

                $vendorName = $this->cellByAny($values, $headerMap, ['Nama Vendor', 'Nama Vendor 2', 'VENDOR']);
                $vendor = null;
                if ($vendorName !== '') {
                    $vendor = Vendor::query()->firstOrCreate(
                        ['company' => $vendorName],
                        self::VENDOR_DEFAULTS
                    );
                }

                $driverName = $this->cell($values, $headerMap, 'Driver');
                $driver = null;
                if ($driverName !== '') {
                    $driver = Driver::query()->firstOrCreate(
                        ['name' => $driverName],
                        ['status' => 'active']
                    );
                }

                $plate = $this->cell($values, $headerMap, 'Nopol');
                $fleet = null;
                if ($plate !== '') {
                    $fleet = Fleet::query()->firstOrCreate(
                        ['plate_number' => $plate],
                        [
                            'fleet_type_id' => $defaultFleetType->id,
                            'description' => 'Imported',
                            'capacity' => 0,
                            'status' => 'active',
                        ]
                    );
                }

                $order = Order::query()->create([
                    'order_number' => 'IMP-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                    'customer_id' => $customer->id,
                    'consignee_id' => null,
                    'industry_sector_id' => $defaultIndustry->id,
                    'industry_sector_notes' => 'Imported from XLSX',
                    'route_type' => $this->mapRoute($route),
                    'route_notes' => $route,
                    'status' => 'delivered',
                    'payment_status' => 'paid',
                    'load' => 'other',
                    'load_notes' => null,
                    'etd' => ($travelDate ?? now())->toDateString(),
                    'eta' => ($etaDate ?? ($travelDate ?? now()))->toDateString(),
                    'origin' => $origin,
                    'destination' => $destination,
                    'distance' => 0,
                    'description' => $this->cell($values, $headerMap, 'Cargo Manifest') ?: 'Imported',
                    'sales_amount' => $sales,
                    'created_by' => Auth::id() ?: 1,
                    'created_at' => $travelDate ?? now(),
                    'updated_at' => $travelDate ?? now(),
                ]);

                // Internal cost (fleet) details
                $internalCostMap = [
                    'Uang Jalan' => 'Uang Jalan',
                    'Solar' => 'Solar',
                    'Tol' => 'Tol',
                    'Pelabuhan' => 'Pelabuhan',
                    'Lain-lain' => 'Lain-lain',
                    'Sewa Truck' => 'Sewa Truck',
                ];
                $internalTotal = 0;
                $internalDetails = [];
                foreach ($internalCostMap as $col => $label) {
                    if (! isset($headerMap[$this->normalizeHeader($col)])) {
                        continue;
                    }
                    $amt = (int) round($this->toNumber($this->cell($values, $headerMap, $col, false)));
                    if ($amt > 0) {
                        $internalTotal += $amt;
                        $internalDetails[] = ['name' => $label, 'amount' => $amt];
                    }
                }

                if ($internalTotal > 0) {
                    $fleetCost = OrderCost::query()->create([
                        'order_id' => $order->id,
                        'moda' => $this->cell($values, $headerMap, 'MOT (MODE OF TRANSPORTATION)') ?: 'LAND',
                        'type_unit' => 'unit',
                        'type' => 'fleet',
                        'vendor_id' => null,
                        'fleet_id' => $fleet?->id,
                        'driver_id' => $driver?->id,
                        'description' => 'Imported internal costs',
                        'created_at' => $travelDate ?? now(),
                        'updated_at' => $travelDate ?? now(),
                    ]);

                    foreach ($internalDetails as $d) {
                        OrderCostDetail::query()->create([
                            'order_cost_id' => $fleetCost->id,
                            'name' => $d['name'],
                            'amount' => $d['amount'],
                            'description' => null,
                            'created_at' => $travelDate ?? now(),
                            'updated_at' => $travelDate ?? now(),
                        ]);
                    }
                }

                // Vendor cost (if available)
                $vendorCost = (int) round($this->toNumber($this->cell($values, $headerMap, 'Biaya Vendor', false)));
                if ($vendor && $vendorCost > 0) {
                    $vendorCostModel = OrderCost::query()->create([
                        'order_id' => $order->id,
                        'moda' => $this->cell($values, $headerMap, 'MOT (MODE OF TRANSPORTATION)') ?: 'LAND',
                        'type_unit' => 'unit',
                        'type' => 'vendor',
                        'vendor_id' => $vendor->id,
                        'fleet_id' => null,
                        'driver_id' => null,
                        'description' => 'Imported vendor cost',
                        'created_at' => $travelDate ?? now(),
                        'updated_at' => $travelDate ?? now(),
                    ]);

                    OrderCostDetail::query()->create([
                        'order_cost_id' => $vendorCostModel->id,
                        'name' => 'Biaya Vendor',
                        'amount' => $vendorCost,
                        'description' => null,
                        'created_at' => $travelDate ?? now(),
                        'updated_at' => $travelDate ?? now(),
                    ]);

                    // Create Vendor Order Credit + payment snapshot if columns exist
                    $credit = VendorOrderCredit::query()->create([
                        'invoice_number' => 'VOC-IMP-'.now()->format('Ym').'-'.Str::upper(Str::random(5)),
                        'total_cost' => $vendorCost,
                        'created_by' => Auth::id() ?: 1,
                        'status' => 'unpaid',
                        'created_at' => $travelDate ?? now(),
                        'updated_at' => $travelDate ?? now(),
                    ]);

                    VendorOrderCreditCostOrder::query()->create([
                        'vendor_order_credit_id' => $credit->id,
                        'order_cost_id' => $vendorCostModel->id,
                        'total_cost' => $vendorCost,
                        'created_at' => $travelDate ?? now(),
                        'updated_at' => $travelDate ?? now(),
                    ]);

                    $vendorPaid = (int) round($this->toNumber($this->cell($values, $headerMap, 'Bayar', false)));
                    $vendorDebt = (int) round($this->toNumber($this->cell($values, $headerMap, 'Hutang', false)));
                    if ($vendorPaid > 0) {
                        VendorOrderCreditDetail::query()->create([
                            'vendor_order_credit_id' => $credit->id,
                            'description' => 'Imported vendor payment',
                            'date' => ($travelDate ?? now())->toDateString(),
                            'amount' => $vendorPaid,
                            'file' => null,
                            'approved_by' => Auth::id() ?: 1,
                            'approval_note' => 'Imported',
                            'approval_file' => null,
                            'approved_at' => ($travelDate ?? now())->toDateString(),
                            'created_at' => $travelDate ?? now(),
                            'updated_at' => $travelDate ?? now(),
                        ]);
                    }

                    if ($vendorDebt <= 0 && $vendorPaid >= $vendorCost) {
                        $credit->update(['status' => 'paid']);
                    } elseif ($vendorPaid > 0 && $vendorPaid < $vendorCost) {
                        $credit->update(['status' => 'partially_paid']);
                    }
                }

                // Invoice from sheet
                $invoiceNo = $this->cell($values, $headerMap, 'No Invoice');
                $invoiceDate = $this->toDate($this->cell($values, $headerMap, 'Tgl Invoice', false)) ?? $travelDate ?? now();
                $paidDate = $this->toDate($this->cell($values, $headerMap, 'Tgl Pelunasan', false));
                $paidAmount = (int) round($this->toNumber($this->cell($values, $headerMap, 'Nominal', false)));

                if ($invoiceNo === '') {
                    $invoiceNo = 'IMP-INV-'.now()->format('Ym').'-'.Str::upper(Str::random(5));
                }

                $invoice = Invoice::query()->create([
                    'invoice_number' => $invoiceNo,
                    'date' => $invoiceDate->toDateString(),
                    'customer_id' => $customer->id,
                    'total_amount' => $sales,
                    'type' => 'term_of_payment',
                    'status' => 'pending',
                    'due_date' => 30,
                    'description' => 'Imported from XLSX',
                    'created_at' => $invoiceDate,
                    'updated_at' => $invoiceDate,
                ]);

                $invoice->orders()->attach($order->id, [
                    'amount' => $sales,
                    'unit' => 'job',
                    'description' => 'Imported',
                    'created_at' => $invoiceDate,
                    'updated_at' => $invoiceDate,
                ]);

                if ($paidAmount > 0) {
                    InvoiceDebit::query()->create([
                        'invoice_id' => $invoice->id,
                        'file' => null,
                        'description' => 'Imported payment',
                        'date' => ($paidDate ?? $invoiceDate)->toDateString(),
                        'amount' => $paidAmount,
                        'created_at' => $invoiceDate,
                        'updated_at' => $invoiceDate,
                    ]);
                }

                if ($paidAmount >= $sales && $sales > 0) {
                    $invoice->update(['status' => 'paid']);
                } elseif ($paidAmount > 0 && $paidAmount < $sales) {
                    $invoice->update(['status' => 'partially_paid']);
                }

                $imported++;
            }
        });

        return redirect()->back()->with('success', "Import selesai. Imported: {$imported}, Skipped: {$skipped}.");
    }

    private function cell(array $values, array $headerMap, string $name, bool $forceString = true)
    {
        $key = $this->normalizeHeader($name);
        if (! array_key_exists($key, $headerMap)) {
            return $forceString ? '' : null;
        }
        $idx = $headerMap[$key];
        $v = $values[$idx] ?? '';

        if ($v === null) {
            return $forceString ? '' : null;
        }

        if ($forceString) {
            return is_string($v) ? trim($v) : (string) $v;
        }

        return $v;
    }

    private function cellByAny(array $values, array $headerMap, array $names): string
    {
        foreach ($names as $name) {
            $v = $this->cell($values, $headerMap, $name);
            if (trim($v) !== '') {
                return $v;
            }
        }

        return '';
    }

    private function buildHeaderMap(array $headerRow): array
    {
        $headerMap = [];
        foreach ($headerRow as $idx => $name) {
            $key = is_string($name) ? $this->normalizeHeader($name) : '';
            if ($key !== '') {
                $headerMap[$key] = $idx;
            }
        }

        return $headerMap;
    }

    private function detectHeaderRow($sheet, string $highestCol, int $highestRow): int
    {
        $maxScan = min(10, $highestRow);
        for ($candidate = 1; $candidate <= $maxScan; $candidate++) {
            $row = $sheet->rangeToArray("A{$candidate}:{$highestCol}{$candidate}", null, false, true, false)[0] ?? [];
            $map = $this->buildHeaderMap($row);
            if (
                isset($map[$this->normalizeHeader('Tgl Perjalanan')]) &&
                isset($map[$this->normalizeHeader('Origin')]) &&
                isset($map[$this->normalizeHeader('Destinasi')]) &&
                isset($map[$this->normalizeHeader('Rute')]) &&
                isset($map[$this->normalizeHeader('Customer')]) &&
                isset($map[$this->normalizeHeader('Pendapatan')])
            ) {
                return $candidate;
            }
        }

        return 1;
    }

    private function normalizeHeader(string $value): string
    {
        $v = trim($value);
        $v = preg_replace('/\\s+/u', ' ', $v) ?? $v;

        return Str::lower($v);
    }

    private function toNumber(mixed $raw): float
    {
        if ($raw === null) {
            return 0;
        }

        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }

        $s = trim((string) $raw);
        if ($s === '') {
            return 0;
        }

        // Clean common currency/text
        $s = str_replace(["\u{00A0}", 'Rp', 'rp', 'IDR', 'idr', ' '], ['', '', '', '', '', ''], $s);

        // If it's already a plain decimal number (e.g. 3258387.0967742)
        if (preg_match('/^-?\\d+(?:\\.\\d+)?$/', $s)) {
            return (float) $s;
        }

        // Indonesian thousands format: 1.234.567 or 1.234.567,89
        if (preg_match('/^-?\\d{1,3}(?:\\.\\d{3})+(?:,\\d+)?$/', $s)) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);

            return (float) $s;
        }

        // Fallback: keep digits, dot, comma, minus, then normalize comma->dot if no dot exists
        $s = preg_replace('/[^0-9,\\.\\-]/', '', $s) ?? '0';
        if (str_contains($s, ',') && ! str_contains($s, '.')) {
            $s = str_replace(',', '.', $s);
        } else {
            // remove thousands commas if both present and dot likely decimal
            $s = str_replace(',', '', $s);
        }

        return (float) $s;
    }

    private function toDate(mixed $raw): ?Carbon
    {
        if ($raw === null) {
            return null;
        }

        $s = trim((string) $raw);
        if ($s === '' || $s === '0') {
            return null;
        }

        // Excel date serial (like 45658)
        if (is_numeric($s)) {
            try {
                $dt = ExcelDate::excelToDateTimeObject((float) $s);

                return Carbon::instance($dt);
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse($s);
        } catch (\Throwable) {
            return null;
        }
    }

    private function mapRoute(string $route): string
    {
        $r = Str::lower(trim($route));
        if ($r === 'pp' || Str::contains($r, 'round')) {
            return 'round_trip';
        }
        if (Str::contains($r, 'daily')) {
            return 'daily';
        }

        return 'one_way';
    }
}
