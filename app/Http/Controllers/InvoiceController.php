<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Expedition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class InvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Invoice::with(['expedition.customer', 'expedition.route', 'creator', 'credits', 'debits']);


        // Search by invoice number or expedition order number
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('expedition', function ($expQuery) use ($search) {
                      $expQuery->where('order_number', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by customer name
        if ($request->filled('customer')) {
            $customer = $request->customer;
            $query->whereHas('expedition.customer', function ($customerQuery) use ($customer) {
                $customerQuery->where('name', 'like', "%{$customer}%");
            });
        }

        // Filter by route (origin, destination, or route name)
        if ($request->filled('route')) {
            $route = $request->route;
            $query->whereHas('expedition', function ($expQuery) use ($route) {
                $expQuery->where('origin', 'like', "%{$route}%")
                         ->orWhere('destination', 'like', "%{$route}%")
                         ->orWhereHas('route', function ($routeQuery) use ($route) {
                             $routeQuery->where('name', 'like', "%{$route}%");
                         });
            });
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('invoice_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('invoice_date', '<=', $request->date_to);
        }

        // Build summary based on active filters (before pagination)
        $summaryCollection = (clone $query)
            ->with(['credits:id,invoice_id,amount', 'debits:id,invoice_id,amount'])
            ->get(['id', 'revenue', 'cost']);

        $totalInvoices = $summaryCollection->count();
        $totalRevenue = (int) $summaryCollection->sum('revenue');
        $totalCost = (int) $summaryCollection->sum('cost');
        $totalProfit = $totalRevenue - $totalCost;
        $avgProfit = $totalInvoices > 0 ? (int) floor($totalProfit / $totalInvoices) : 0;

        $remainingCredit = (int) $summaryCollection->sum(function ($inv) {
            $creditsSum = (int) ($inv->credits?->sum('amount') ?? 0);
            $cost = (int) ($inv->cost ?? 0);
            return max(0, $cost - $creditsSum);
        });
        $remainingDebit = (int) $summaryCollection->sum(function ($inv) {
            $debitsSum = (int) ($inv->debits?->sum('amount') ?? 0);
            $revenue = (int) ($inv->revenue ?? 0);
            return max(0, $revenue - $debitsSum);
        });

        $creditPaid = (int) $summaryCollection->filter(function ($inv) {
            $creditsSum = (int) ($inv->credits?->sum('amount') ?? 0);
            return $creditsSum >= (int) ($inv->cost ?? 0);
        })->count();
        $debitPaid = (int) $summaryCollection->filter(function ($inv) {
            $debitsSum = (int) ($inv->debits?->sum('amount') ?? 0);
            return $debitsSum >= (int) ($inv->revenue ?? 0);
        })->count();
        $fullyPaid = (int) $summaryCollection->filter(function ($inv) {
            $creditsSum = (int) ($inv->credits?->sum('amount') ?? 0);
            $debitsSum = (int) ($inv->debits?->sum('amount') ?? 0);
            return $creditsSum >= (int) ($inv->cost ?? 0) && $debitsSum >= (int) ($inv->revenue ?? 0);
        })->count();

        $summary = [
            'total_invoices' => $totalInvoices,
            'total_revenue' => $totalRevenue,
            'total_cost' => $totalCost,
            'total_profit' => $totalProfit,
            'average_profit' => $avgProfit,
            'remaining_credit' => $remainingCredit,
            'remaining_debit' => $remainingDebit,
            'credit_paid' => $creditPaid,
            'debit_paid' => $debitPaid,
            'fully_paid' => $fullyPaid,
        ];

        $invoices = $query->orderBy('created_at', 'desc')->paginate(15);

        return Inertia::render('Finance/Invoices/Index', [
            'invoices' => $invoices,
            'filters' => $request->only(['search', 'customer', 'route', 'origin', 'destination', 'date_from', 'date_to']),
            'summary' => $summary,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $query = Expedition::with(['customer', 'consignee', 'fleet', 'driver', 'vendor', 'route'])
            ->whereDoesntHave('invoices')
            ->where('status', 'in_progress');

        // Only in_progress expeditions are shown, no need for status filter

        // Search by order number or customer name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($customerQuery) use ($search) {
                      $customerQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('input_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('input_date', '<=', $request->date_to);
        }

        $expeditions = $query->orderBy('input_date', 'desc')->paginate(15);

        return Inertia::render('Finance/Invoices/Create', [
            'expeditions' => $expeditions,
            'filters' => $request->only(['search', 'date_from', 'date_to']),
        ]);
    }

    /**
     * Show the form for creating invoice for specific expedition.
     */
    public function createForExpedition(Expedition $expedition)
    {
        // Check if expedition already has invoice
        if ($expedition->invoices()->exists()) {
            return redirect()->route('invoices.create')
                ->with('error', 'Expedition already has an invoice.');
        }

        $expedition->load([
            'customer',
            'consignee',
            'fleet.fleetType',
            'driver',
            'vendor',
            'route',
            'industrySector',
            'vendorCosts',
            'fleetCosts',
            'otherCosts'
        ]);

        // Calculate total costs
        $totalVendorCost = $expedition->vendorCosts?->total_cost ?? 0;
        $totalFleetCost = $expedition->fleetCosts?->total_cost ?? 0;
        $totalOtherCosts = $expedition->otherCosts->sum('amount');
        $totalCost = $totalVendorCost + $totalFleetCost + $totalOtherCosts;

        // Get default due dates from customer and vendor
        $defaultDueDateCredit = $expedition->vendor?->due_date ?? 0;
        $defaultDueDateDebit = $expedition->customer?->due_date ?? 0;

        return Inertia::render('Finance/Invoices/CreateForExpedition', [
            'expedition' => $expedition,
            'totalCost' => $totalCost,
            'invoiceNumber' => Invoice::generateInvoiceNumber(),
            'defaultDueDateCredit' => $defaultDueDateCredit,
            'defaultDueDateDebit' => $defaultDueDateDebit,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'expedition_id' => 'required|exists:expeditions,id',
            'invoice_number' => 'required|string|unique:invoices,invoice_number',
            'invoice_date' => 'required|date',
            'revenue' => 'required|integer|min:0',
            'cost' => 'required|integer|min:0',
            'type_credit' => 'required|in:cash,top',
            'type_debit' => 'required|in:cash,top',
            // due_date_credit required jika type_credit adalah top
            'due_date_credit' => 'required_if:type_credit,top|nullable|integer|min:1',
            // due_date_debit required jika type_debit adalah top
            'due_date_debit' => 'required_if:type_debit,top|nullable|integer|min:1',
        ]);

        // Check if expedition already has invoice
        $existingInvoice = Invoice::where('expedition_id', $request->expedition_id)->first();
        if ($existingInvoice) {
            return back()->withErrors(['expedition_id' => 'Expedition already has an invoice.']);
        }

        $data = $request->only([
            'expedition_id',
            'invoice_number',
            'invoice_date',
            'revenue',
            'cost',
            'type_credit',
            'type_debit',
            'due_date_credit',
            'due_date_debit',
        ]);
        $data['created_by'] = auth()->id();

        Invoice::create($data);

        return redirect()->route('invoices.index')
            ->with('success', 'Invoice created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Invoice $invoice)
    {
        $invoice->load([
            'expedition.customer',
            'expedition.consignee',
            'expedition.fleet',
            'expedition.driver',
            'expedition.vendor',
            'expedition.route',
            'expedition.industrySector',
            'expedition.vendorCosts',
            'expedition.fleetCosts',
            'expedition.otherCosts',
            'creator',
            'credits.creator',
            'debits.creator'
        ]);

        return Inertia::render('Finance/Invoices/Show', [
            'invoice' => $invoice,
        ]);
    }

    /**
     * Store a new credit payment.
     */
    public function storeCredit(Request $request, Invoice $invoice)
    {
        $request->validate([
            'date' => 'required|date',
            'amount' => 'required|integer|min:1',
            'description' => 'nullable|string|max:255',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        // Validate amount based on type_credit
        if ($invoice->type_credit === 'cash') {
            // For cash, amount must equal cost and only one credit allowed
            if ($invoice->credits()->count() > 0) {
                return back()->withErrors(['amount' => 'Cash invoice can only have one credit payment.']);
            }
            if ((int)$request->amount != (int)$invoice->cost) {
                return back()->withErrors(['amount' => 'Cash payment must equal the total cost.']);
            }
        } else {
            // For TOP, check if total credits would exceed cost
            $totalCredits = $invoice->credits()->sum('amount') + $request->amount;
            if ($totalCredits > $invoice->cost) {
                return back()->withErrors(['amount' => 'Total credits cannot exceed the invoice cost.']);
            }
        }

        $data = $request->only(['date', 'amount', 'description']);
        $data['invoice_id'] = $invoice->id;
        $data['created_by'] = auth()->id();

        // Handle file upload
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $filename = 'credit_' . $invoice->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('invoices/credits', $filename, 'public');
            $data['attachment'] = $path;
        }

        \App\Models\InvoiceCredit::create($data);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Credit payment recorded successfully.');
    }

    /**
     * Store a new debit payment.
     */
    public function storeDebit(Request $request, Invoice $invoice)
    {
        $request->validate([
            'date' => 'required|date',
            'amount' => 'required|integer|min:1',
            'description' => 'nullable|string|max:255',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        // Validate amount based on type_debit
        if ($invoice->type_debit === 'cash') {
            // For cash, amount must equal revenue and only one debit allowed
            if ($invoice->debits()->count() > 0) {
                return back()->withErrors(['amount' => 'Cash invoice can only have one debit payment.']);
            }
            if ((int)$request->amount != (int)$invoice->revenue) {
                return back()->withErrors(['amount' => 'Cash payment must equal the total revenue.']);
            }
        } else {
            // For TOP, check if total debits would exceed revenue
            $totalDebits = $invoice->debits()->sum('amount') + $request->amount;
            if ($totalDebits > $invoice->revenue) {
                return back()->withErrors(['amount' => 'Total debits cannot exceed the invoice revenue.']);
            }
        }

        $data = $request->only(['date', 'amount', 'description']);
        $data['invoice_id'] = $invoice->id;
        $data['created_by'] = auth()->id();

        // Handle file upload
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $filename = 'debit_' . $invoice->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('invoices/debits', $filename, 'public');
            $data['attachment'] = $path;
        }

        \App\Models\InvoiceDebit::create($data);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Debit payment recorded successfully.');
    }
}