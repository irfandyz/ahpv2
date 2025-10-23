<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceOrder;
use App\Models\Order;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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
        
        if (!$customerId) {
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
        
        if (!$customerId || empty($orderIds)) {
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
            'invoice_number' => 'required|string|max:255',
            'date' => 'required|date',
            'type' => 'required|in:cash,term_of_payment',
            'due_date' => 'required|integer|min:1',
            'description' => 'nullable|string',
            'total_amount' => 'required|numeric|min:0',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        
        $orders = Order::whereIn('id', $validated['order_ids'])
            ->where('customer_id', $validated['customer_id'])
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
            'invoice_number' => 'required|string|max:255|unique:invoices,invoice_number',
            'date' => 'required|date',
            'type' => 'required|in:cash,term_of_payment',
            'due_date' => 'required|integer|min:1',
            'description' => 'nullable|string',
            'total_amount' => 'required|numeric|min:0',
        ]);

        // Create invoice
        $invoice = Invoice::create([
            'invoice_number' => $validated['invoice_number'],
            'date' => $validated['date'],
            'customer_id' => $validated['customer_id'],
            'total_amount' => $validated['total_amount'],
            'type' => $validated['type'],
            'status' => 'pending',
            'due_date' => $validated['due_date'],
            'description' => $validated['description'],
        ]);

        // Create invoice orders
        foreach ($validated['order_ids'] as $orderId) {
            $order = Order::find($orderId);
            InvoiceOrder::create([
                'invoice_id' => $invoice->id,
                'order_id' => $orderId,
                'amount' => $order->sales_amount,
                'unit' => 'order',
                'description' => "Order {$order->order_number}",
            ]);
        }

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', 'Invoice created successfully.');
    }

    /**
     * Display the specified invoice.
     */
    public function show(Invoice $invoice): Response
    {
        $invoice->load(['customer', 'orders', 'invoiceOrders.order']);
        
        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice,
        ]);
    }

    /**
     * Remove the specified invoice from storage.
     */
    public function destroy(Invoice $invoice)
    {
        // Delete related invoice orders first
        $invoice->invoiceOrders()->delete();
        
        // Delete the invoice
        $invoice->delete();

        return redirect()->route('invoices.index')
            ->with('success', 'Invoice deleted successfully.');
    }
}
