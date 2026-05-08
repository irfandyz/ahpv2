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
use Illuminate\Http\JsonResponse;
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

    /**
     * Pratinjau per baris: Pendapatan (sales) vs biaya internal per kolom + biaya vendor, tanpa menyimpan ke DB.
     */
    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|max:51200|mimes:xlsx',
            'sheet' => 'required|string',
        ]);

        $sheetName = $validated['sheet'];
        if ($sheetName !== 'Sheet1') {
            return response()->json(['message' => 'Import sheet ini hanya mendukung template: Sheet1.'], 422);
        }

        $path = $request->file('file')->getRealPath();
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        $sheet = $spreadsheet->getSheetByName($sheetName);
        if (! $sheet) {
            return response()->json(['message' => 'Sheet tidak ditemukan di file XLSX.'], 422);
        }

        $highestRow = $sheet->getHighestDataRow();
        $highestCol = $sheet->getHighestDataColumn();
        $headerLine = $this->detectHeaderRow($sheet, $highestCol, $highestRow);
        $headerRow = $this->sheetRowToArray($sheet, $headerLine, $highestCol, calculateFormulas: false);
        $headerMap = $this->buildHeaderMap($headerRow);

        $requiredColumns = ['Tgl Perjalanan', 'Origin', 'Destinasi', 'Rute', 'Customer', 'Pendapatan'];
        foreach ($requiredColumns as $col) {
            if (! array_key_exists($this->normalizeHeader($col), $headerMap)) {
                return response()->json([
                    'message' => "Kolom wajib '{$col}' tidak ditemukan di sheet template.",
                ], 422);
            }
        }

        $rows = [];
        $skipped = [];
        $totals = [
            'importable_rows' => 0,
            'skipped_rows' => 0,
            'sum_sales' => 0,
            'sum_internal_cost' => 0,
            'sum_vendor_cost' => 0,
            'sum_total_cost' => 0,
        ];

        for ($row = $headerLine + 1; $row <= $highestRow; $row++) {
            // Hitung rumus Excel agar Biaya Vendor / Pendapatan yang berupa formula sesuai file
            $values = $this->sheetRowToArray($sheet, $row, $highestCol, calculateFormulas: true);

            $customerName = $this->cell($values, $headerMap, 'Customer');
            $origin = $this->cell($values, $headerMap, 'Origin');
            $destination = $this->cell($values, $headerMap, 'Destinasi');
            $route = $this->cell($values, $headerMap, 'Rute');
            $money = $this->parseRowMoneyTotals($values, $headerMap);
            $sales = $money['sales'];

            if ($customerName === '' || $origin === '' || $destination === '' || $route === '' || $sales <= 0) {
                $skipped[] = [
                    'excel_row' => $row,
                    'reason' => 'missing_required_fields_or_non_positive_sales',
                    'customer' => $customerName,
                    'sales' => $sales,
                ];
                $totals['skipped_rows']++;

                continue;
            }

            $totals['importable_rows']++;
            $totals['sum_sales'] += $sales;
            $totals['sum_internal_cost'] += $money['internal_total'];
            $totals['sum_vendor_cost'] += $money['vendor_cost'];
            $totals['sum_total_cost'] += $money['total_cost'];

            $rows[] = [
                'excel_row' => $row,
                'customer' => $customerName,
                'origin' => $origin,
                'destination' => $destination,
                'route' => $route,
                'sales' => $sales,
                'cost' => [
                    'internal_lines' => $money['internal_lines'],
                    'internal_total' => $money['internal_total'],
                    'vendor' => $money['vendor_cost'],
                    'total' => $money['total_cost'],
                ],
                'margin' => $sales - $money['total_cost'],
            ];
        }

        return response()->json([
            'sheet' => $sheetName,
            'header_row' => $headerLine,
            'totals' => $totals,
            'rows' => $rows,
            'skipped' => $skipped,
        ]);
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
        $headerRow = $this->sheetRowToArray($sheet, $headerLine, $highestCol, calculateFormulas: false);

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
                $values = $this->sheetRowToArray($sheet, $row, $highestCol, calculateFormulas: true);

                $customerName = $this->cell($values, $headerMap, 'Customer');
                $origin = $this->cell($values, $headerMap, 'Origin');
                $destination = $this->cell($values, $headerMap, 'Destinasi');
                $route = $this->cell($values, $headerMap, 'Rute');
                $money = $this->parseRowMoneyTotals($values, $headerMap);
                $sales = $money['sales'];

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

                $vendorName = $this->cell($values, $headerMap, 'Nama Vendor');
                $vendorCost = $money['vendor_cost'];
                $vendor = null;
                if ($vendorName !== '') {
                    $vendor = Vendor::query()->firstOrCreate(
                        ['company' => $vendorName],
                        self::VENDOR_DEFAULTS
                    );
                } elseif ($vendorCost > 0) {
                    // Biaya vendor ada tapi nama kosong: vendor placeholder (nomor baris Excel tidak disimpan ke sistem)
                    $vendor = Vendor::query()->firstOrCreate(
                        ['company' => 'Import Vendor (Unnamed)'],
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
                    'description' => 'Imported',
                    'sales_amount' => $sales,
                    'created_by' => Auth::id() ?: 1,
                    'created_at' => $travelDate ?? now(),
                    'updated_at' => $travelDate ?? now(),
                ]);

                // Tanggal bisnis kredit/debit = ETA order (sama persis kolom orders.eta); timestamp DB = saat import
                $paymentDateOnEta = Carbon::parse($order->eta)->startOfDay();
                $importTimestamp = now();

                $internalTotal = $money['internal_total'];
                $internalDetails = [];
                foreach ($money['internal_lines'] as $label => $amt) {
                    $internalDetails[] = ['name' => $label, 'amount' => $amt];
                }

                if ($internalTotal > 0) {
                    $fleetCost = OrderCost::query()->create([
                        'order_id' => $order->id,
                        'moda' => 'LAND',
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
                if ($vendor && $vendorCost > 0) {
                    $vendorCostModel = OrderCost::query()->create([
                        'order_id' => $order->id,
                        'moda' => 'LAND',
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

                    $credit = VendorOrderCredit::query()->create([
                        'invoice_number' => $this->importVendorCreditNumber($row),
                        'total_cost' => $vendorCost,
                        'created_by' => Auth::id() ?: 1,
                        'status' => 'unpaid',
                        'created_at' => $importTimestamp,
                        'updated_at' => $importTimestamp,
                    ]);

                    VendorOrderCreditCostOrder::query()->create([
                        'vendor_order_credit_id' => $credit->id,
                        'order_cost_id' => $vendorCostModel->id,
                        'total_cost' => $vendorCost,
                        'created_at' => $importTimestamp,
                        'updated_at' => $importTimestamp,
                    ]);

                    // Import: lunaskan credit vendor (1 pembayaran = total biaya)
                    VendorOrderCreditDetail::query()->create([
                        'vendor_order_credit_id' => $credit->id,
                        'description' => 'Pelunasan otomatis (import)',
                        'date' => $paymentDateOnEta->toDateString(),
                        'amount' => $vendorCost,
                        'file' => null,
                        'approved_by' => Auth::id() ?: 1,
                        'approval_note' => 'Imported',
                        'approval_file' => null,
                        'approved_at' => $paymentDateOnEta->toDateString(),
                        'created_at' => $importTimestamp,
                        'updated_at' => $importTimestamp,
                    ]);
                    $credit->update(['status' => 'paid']);
                }

                // Invoice: tanggal faktur = ETA order; debit: tanggal pembayaran = ETA order; created_at = waktu import
                $invoiceNo = $this->importInvoiceNumber($row);

                $invoice = Invoice::query()->create([
                    'invoice_number' => $invoiceNo,
                    'date' => $paymentDateOnEta->toDateString(),
                    'customer_id' => $customer->id,
                    'total_amount' => $sales,
                    'type' => 'term_of_payment',
                    'status' => 'paid',
                    'due_date' => 30,
                    'description' => 'Imported from XLSX',
                    'created_at' => $importTimestamp,
                    'updated_at' => $importTimestamp,
                ]);

                $invoice->orders()->attach($order->id, [
                    'amount' => $sales,
                    'unit' => 'job',
                    'description' => 'Imported',
                    'created_at' => $importTimestamp,
                    'updated_at' => $importTimestamp,
                ]);

                InvoiceDebit::query()->create([
                    'invoice_id' => $invoice->id,
                    'file' => null,
                    'description' => 'Pelunasan otomatis (import)',
                    'date' => $paymentDateOnEta->toDateString(),
                    'amount' => $sales,
                    'created_at' => $importTimestamp,
                    'updated_at' => $importTimestamp,
                ]);

                $imported++;
            }
        });

        return redirect()->back()->with('success', "Import selesai. Imported: {$imported}, Skipped: {$skipped}.");
    }

    /**
     * Pendapatan + biaya per kolom template (1 kolom Excel = 1 baris detail internal jika > 0).
     *
     * @return array{sales: int, internal_lines: array<string, int>, internal_total: int, vendor_cost: int, total_cost: int}
     */
    private function parseRowMoneyTotals(array $values, array $headerMap): array
    {
        $sales = $this->toMoneyInt($this->cell($values, $headerMap, 'Pendapatan', false));

        $internalLines = [];
        $internalTotal = 0;
        foreach ($this->internalCostColumnMap() as $col => $label) {
            if (! isset($headerMap[$this->normalizeHeader($col)])) {
                continue;
            }
            $amt = $this->toMoneyInt($this->cell($values, $headerMap, $col, false));
            if ($amt > 0) {
                $internalLines[$label] = $amt;
                $internalTotal = $internalTotal + $amt;
            }
        }

        $vendorCost = $this->toMoneyInt($this->cellByFirstColumn($values, $headerMap, [
            'Biaya Vendor',
            'Biaya vendor',
            'Vendor Cost',
            'Total Vendor',
        ], false));

        return [
            'sales' => $sales,
            'internal_lines' => $internalLines,
            'internal_total' => $internalTotal,
            'vendor_cost' => $vendorCost,
            'total_cost' => $internalTotal + $vendorCost,
        ];
    }

    /**
     * @return array<string, string> nama kolom Excel => label detail biaya internal
     */
    private function internalCostColumnMap(): array
    {
        return [
            'Uang Jalan' => 'Uang Jalan',
            'Solar' => 'Solar',
            'Tol' => 'Tol',
            'Pelabuhan' => 'Pelabuhan',
            'Lain-lain' => 'Lain-lain',
        ];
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

    /**
     * Ambil sel dari kolom pertama yang namanya cocok (header duplikat di kanan sheet tidak menimpa kolom data).
     *
     * @param  list<string>  $columnNames
     */
    private function cellByFirstColumn(array $values, array $headerMap, array $columnNames, bool $forceString = true): mixed
    {
        foreach ($columnNames as $name) {
            $key = $this->normalizeHeader($name);
            if (! array_key_exists($key, $headerMap)) {
                continue;
            }

            return $this->cell($values, $headerMap, $name, $forceString);
        }

        return $forceString ? '' : null;
    }

    /**
     * @return list<mixed>
     */
    private function sheetRowToArray(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, string $highestCol, bool $calculateFormulas): array
    {
        return $sheet->rangeToArray("A{$row}:{$highestCol}{$row}", null, $calculateFormulas, false, false)[0] ?? [];
    }

    private function buildHeaderMap(array $headerRow): array
    {
        $headerMap = [];
        foreach ($headerRow as $idx => $name) {
            $key = is_string($name) ? $this->normalizeHeader($name) : '';
            if ($key !== '' && ! array_key_exists($key, $headerMap)) {
                $headerMap[$key] = $idx;
            }
        }

        return $headerMap;
    }

    private function detectHeaderRow($sheet, string $highestCol, int $highestRow): int
    {
        $maxScan = min(10, $highestRow);
        for ($candidate = 1; $candidate <= $maxScan; $candidate++) {
            $row = $this->sheetRowToArray($sheet, $candidate, $highestCol, calculateFormulas: false);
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

    /**
     * Paksa nominal menjadi integer sebelum dijumlahkan/disimpan (hindari string dari Excel / JSON).
     */
    private function toMoneyInt(mixed $raw): int
    {
        if ($raw === null || $raw === '') {
            return 0;
        }

        if (is_bool($raw)) {
            return 0;
        }

        if (is_int($raw)) {
            return $raw;
        }

        if (is_float($raw)) {
            return is_finite($raw) ? (int) round($raw) : 0;
        }

        $n = $this->toNumber($raw);

        return is_finite($n) ? (int) round($n) : 0;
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

        // English/Excel US grouping: 5,000,000 atau 5,000,000.50 (harus sebelum cabang titik Indonesia)
        if (preg_match('/^-?\\d{1,3}(?:,\\d{3})+(?:\\.\\d+)?$/', $s)) {
            return (float) str_replace(',', '', $s);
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

    /**
     * Nomor invoice unik per baris file (template tidak menyediakan No Invoice; nomor referensi Excel tidak dipakai).
     */
    private function importInvoiceNumber(int $excelRow): string
    {
        return 'IMP-INV-'.now()->format('Ymd').'-R'.$excelRow.'-'.Str::lower(Str::random(8));
    }

    private function importVendorCreditNumber(int $excelRow): string
    {
        return 'IMP-VOC-'.now()->format('Ymd').'-R'.$excelRow.'-'.Str::lower(Str::random(8));
    }
}
