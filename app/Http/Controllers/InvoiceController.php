<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceDebit;
use App\Models\InvoiceOrder;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    /**
     * Display a listing of invoices.
     */
    public function index(Request $request): Response
    {
        $perPage = $request->get('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50]) ? (int) $perPage : 15;
        $search = trim((string) $request->get('search', ''));

        $invoicesQuery = Invoice::with(['customer', 'orders']);

        if ($search !== '') {
            $invoicesQuery->where(function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where('invoice_number', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('customer', function ($q) use ($like) {
                        $q->where('name', 'like', $like);
                    });
            });
        }

        $invoices = $invoicesQuery->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('Invoices/Index', [
            'invoices' => $invoices,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Show the form for creating a new invoice - Step 1: Select Customer.
     */
    public function createStep1(): Response
    {
        // Get customers that have delivered orders without invoices
        $customers = Customer::whereHas('orders', function ($query) {
            $query->where('status', 'delivered')
                ->whereDoesntHave('invoices');
        })->withCount(['orders' => function ($query) {
            $query->where('status', 'delivered')
                ->whereDoesntHave('invoices');
        }])->get();

        return Inertia::render('Invoices/CreateStep1', [
            'customers' => $customers,
        ]);
    }

    /**
     * Show the form for creating a new invoice - Step 2: Select Orders.
     */
    public function createStep2(Request $request): Response
    {
        $customerId = $request->get('customer_id');

        if (! $customerId) {
            return redirect()->route('invoices.create-step1');
        }

        $customer = Customer::findOrFail($customerId);

        // Get delivered orders for this customer that don't have invoices
        $orders = Order::where('customer_id', $customerId)
            ->where('status', 'delivered')
            ->whereDoesntHave('invoices')
            ->with(['customer', 'consignee', 'industrySector'])
            ->get();

        return Inertia::render('Invoices/CreateStep2', [
            'customer' => $customer,
            'orders' => $orders,
        ]);
    }

    /**
     * Show the form for creating a new invoice - Step 3: Invoice Details.
     */
    public function createStep3(Request $request): Response
    {
        $customerId = $request->get('customer_id');
        $orderIds = $request->get('order_ids', []);

        if (! $customerId || empty($orderIds)) {
            return redirect()->route('invoices.create-step1');
        }

        $customer = Customer::findOrFail($customerId);

        // Get selected orders with their costs
        $orders = Order::whereIn('id', $orderIds)
            ->where('customer_id', $customerId)
            ->where('status', 'delivered')
            ->whereDoesntHave('invoices')
            ->with(['customer', 'consignee', 'industrySector', 'orderCosts.orderCostDetails'])
            ->get();

        // Calculate totals
        $totalCost = 0;
        $totalSales = 0;

        foreach ($orders as $order) {
            $orderCost = $order->orderCosts->sum(function ($cost) {
                return $cost->orderCostDetails->sum('amount');
            });
            $totalCost += $orderCost;
            $totalSales += $order->sales_amount;
        }

        return Inertia::render('Invoices/CreateStep3', [
            'customer' => $customer,
            'orders' => $orders,
            'totals' => [
                'total_cost' => $totalCost,
                'total_sales' => $totalSales,
            ],
            'suggested_invoice_number' => $this->generateInvoiceNumberByDate(now()->toDateString()),
        ]);
    }

    /**
     * Preview the invoice before saving.
     */
    public function preview(Request $request): Response
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'order_ids' => 'required|array',
            'order_ids.*' => 'exists:orders,id',
            'date' => 'required|date',
            'type' => 'required|in:cash,term_of_payment',
            'due_date' => 'required|integer|min:1',
            'description' => 'nullable|string',
            'total_amount' => 'required|numeric|min:0',
        ]);

        $validated['invoice_number'] = $this->generateInvoiceNumberByDate($validated['date']);

        $customer = Customer::findOrFail($validated['customer_id']);

        $orders = Order::whereIn('id', $validated['order_ids'])
            ->where('customer_id', $validated['customer_id'])
            ->where('status', 'delivered')
            ->whereDoesntHave('invoices')
            ->with(['customer', 'consignee', 'industrySector', 'orderCosts.fleet', 'orderCosts.orderCostDetails'])
            ->get();

        // Calculate totals
        $totalCost = 0;
        $totalSales = 0;

        foreach ($orders as $order) {
            $orderCost = $order->orderCosts->sum(function ($cost) {
                return $cost->orderCostDetails->sum('amount');
            });
            $totalCost += $orderCost;
            $totalSales += $order->sales_amount;
        }

        return Inertia::render('Invoices/Preview', [
            'customer' => $customer,
            'orders' => $orders,
            'totals' => [
                'total_cost' => $totalCost,
                'total_sales' => $totalSales,
            ],
            'invoiceData' => $validated,
        ]);
    }

    /**
     * Store a newly created invoice.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'order_ids' => 'required|array',
            'order_ids.*' => 'exists:orders,id',
            'date' => 'required|date',
            'type' => 'required|in:cash,term_of_payment',
            'due_date' => 'required|integer|min:1',
            'description' => 'nullable|string',
            'total_amount' => 'required|numeric|min:0',
        ]);

        $invoiceNumber = $this->generateInvoiceNumberByDate($validated['date']);

        $invoice = DB::transaction(function () use ($validated, $invoiceNumber) {
            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'date' => $validated['date'],
                'customer_id' => $validated['customer_id'],
                'total_amount' => $validated['total_amount'],
                'type' => $validated['type'],
                'status' => 'pending',
                'due_date' => $validated['due_date'],
                'description' => $validated['description'],
            ]);

            foreach ($validated['order_ids'] as $orderId) {
                $order = Order::findOrFail($orderId);
                InvoiceOrder::create([
                    'invoice_id' => $invoice->id,
                    'order_id' => $orderId,
                    'amount' => $order->sales_amount,
                    'unit' => 'order',
                    'description' => "Order {$order->order_number}",
                ]);
            }

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', 'Invoice created successfully.');
    }

    private function generateInvoiceNumberByDate(string $invoiceDate): string
    {
        $date = Carbon::parse($invoiceDate);
        $datePart = $date->format('Ymd');
        $prefix = "INV-{$datePart}-";

        $latestInvoiceNumber = Invoice::where('invoice_number', 'like', "{$prefix}%")
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $nextSequence = 1;

        if ($latestInvoiceNumber && preg_match('/-(\d+)$/', $latestInvoiceNumber, $matches)) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Display the specified invoice.
     */
    public function show(Invoice $invoice): Response
    {
        $invoice->load([
            'customer',
            'orders:orders.id,orders.order_number,orders.origin,orders.destination,orders.sales_amount',
            'orders.orderCosts.fleet',
            'invoiceOrders.order',
            'invoiceDebits',
        ]);

        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice,
        ]);
    }

    /**
     * Print-friendly invoice page (landscape, no app layout).
     */
    public function print(Invoice $invoice): Response
    {
        $invoice->load([
            'customer',
            'orders:orders.id,orders.order_number,orders.origin,orders.destination,orders.sales_amount',
            'orders.orderCosts.fleet',
            'invoiceDebits',
        ]);

        return Inertia::render('Invoices/Print', [
            'invoice' => $invoice,
        ]);
    }

    public function storePayment(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'description' => 'nullable|string|max:255',
            'date' => 'required|date',
            'amount' => 'required|integer|min:1',
            'file' => 'nullable|file|max:10240',
        ]);

        $totalPaid = (int) $invoice->invoiceDebits()->sum('amount');
        $remaining = (int) $invoice->total_amount - $totalPaid;

        if ($validated['amount'] > $remaining) {
            return back()->withErrors([
                'amount' => 'Jumlah pembayaran tidak boleh melebihi sisa tagihan invoice.',
            ]);
        }

        $filePath = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filename = time().'_'.$file->getClientOriginalName();
            $filePath = $file->storeAs('invoice_payments', $filename, 'public');
        }

        InvoiceDebit::create([
            'invoice_id' => $invoice->id,
            'description' => $validated['description'] ?? null,
            'date' => $validated['date'],
            'amount' => $validated['amount'],
            'file' => $filePath,
        ]);

        $this->syncInvoicePaymentStatus($invoice);

        return redirect()->route('invoices.show', $invoice)->with('success', 'Pembayaran invoice berhasil ditambahkan.');
    }

    public function updatePayment(Request $request, Invoice $invoice, InvoiceDebit $invoiceDebit)
    {
        if ($invoiceDebit->invoice_id !== $invoice->id) {
            abort(404);
        }

        $validated = $request->validate([
            'description' => 'nullable|string|max:255',
            'date' => 'required|date',
            'amount' => 'required|integer|min:1',
            'file' => 'nullable|file|max:10240',
        ]);

        $totalPaidWithoutCurrent = (int) $invoice->invoiceDebits()
            ->where('id', '!=', $invoiceDebit->id)
            ->sum('amount');
        $remaining = (int) $invoice->total_amount - $totalPaidWithoutCurrent;

        if ($validated['amount'] > $remaining) {
            return back()->withErrors([
                'amount' => 'Jumlah pembayaran tidak boleh melebihi sisa tagihan invoice.',
            ]);
        }

        $filePath = $invoiceDebit->file;
        if ($request->hasFile('file')) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }

            $file = $request->file('file');
            $filename = time().'_'.$file->getClientOriginalName();
            $filePath = $file->storeAs('invoice_payments', $filename, 'public');
        }

        $invoiceDebit->update([
            'description' => $validated['description'] ?? null,
            'date' => $validated['date'],
            'amount' => $validated['amount'],
            'file' => $filePath,
        ]);

        $this->syncInvoicePaymentStatus($invoice);

        return redirect()->route('invoices.show', $invoice)->with('success', 'Pembayaran invoice berhasil diperbarui.');
    }

    public function deletePayment(Invoice $invoice, InvoiceDebit $invoiceDebit)
    {
        if ($invoiceDebit->invoice_id !== $invoice->id) {
            abort(404);
        }

        if ($invoiceDebit->file && Storage::disk('public')->exists($invoiceDebit->file)) {
            Storage::disk('public')->delete($invoiceDebit->file);
        }

        $invoiceDebit->delete();
        $this->syncInvoicePaymentStatus($invoice);

        return redirect()->route('invoices.show', $invoice)->with('success', 'Pembayaran invoice berhasil dihapus.');
    }

    /**
     * Remove the specified invoice from storage.
     */
    public function destroy(Invoice $invoice)
    {
        // Delete related invoice orders first
        $invoice->invoiceOrders()->delete();
        foreach ($invoice->invoiceDebits as $debit) {
            if ($debit->file && Storage::disk('public')->exists($debit->file)) {
                Storage::disk('public')->delete($debit->file);
            }
        }
        $invoice->invoiceDebits()->delete();

        // Delete the invoice
        $invoice->delete();

        return redirect()->route('invoices.index')
            ->with('success', 'Invoice deleted successfully.');
    }

    private function syncInvoicePaymentStatus(Invoice $invoice): void
    {
        $invoice->refresh();
        $totalPaid = (int) $invoice->invoiceDebits()->sum('amount');
        $totalAmount = (int) $invoice->total_amount;

        if ($totalPaid >= $totalAmount && $totalAmount > 0) {
            $invoice->update(['status' => 'paid']);

            return;
        }

        if ($totalPaid > 0) {
            $invoice->update(['status' => 'partially_paid']);

            return;
        }

        $invoice->update(['status' => 'pending']);
    }
}
