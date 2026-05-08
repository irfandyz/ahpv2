<?php

namespace App\Http\Controllers;

use App\Exports\OrdersExport;
use App\Models\Consignee;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Fleet;
use App\Models\IndustrySector;
use App\Models\Order;
use App\Models\OrderCost;
use App\Models\OrderSchedule;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class OrderController extends Controller
{
    private function appendScheduleToOrder(Order $order): Order
    {
        $schedule = $order->orderSchedule;
        $order->setAttribute('etd_est', $schedule?->etd_est?->toDateTimeString());
        $order->setAttribute('etd_act', $schedule?->etd_act?->toDateTimeString());
        $order->setAttribute('eta_est', $schedule?->eta_est?->toDateTimeString());
        $order->setAttribute('eta_act', $schedule?->eta_act?->toDateTimeString());
        $order->setAttribute('origin', $schedule?->origin);
        $order->setAttribute('destination', $schedule?->destination);
        $order->setAttribute('description', $schedule?->description);
        $order->setAttribute('etd', $schedule?->etd_est?->toDateTimeString());
        $order->setAttribute('eta', $schedule?->eta_est?->toDateTimeString());

        return $order;
    }

    /**
     * Display a listing of orders.
     */
    public function index(Request $request): Response
    {
        $perPage = $request->get('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50]) ? (int) $perPage : 15;
        $search = trim((string) $request->get('search', ''));
        // Cast to string so that null becomes empty string (no filter)
        $statusFilter = (string) $request->get('status', '');
        $routeFilter = (string) $request->get('route_type', '');

        $ordersQuery = Order::with(['customer', 'consignee', 'industrySector', 'createdBy', 'orderCosts', 'orderSchedule']);

        // Search filter
        if ($search !== '') {
            $ordersQuery->where(function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where('order_number', 'like', $like)
                    ->orWhere('route_type', 'like', $like)
                    ->orWhereHas('orderSchedule', function ($q) use ($like) {
                        $q->where('origin', 'like', $like)
                            ->orWhere('destination', 'like', $like)
                            ->orWhere('description', 'like', $like);
                    })
                    ->orWhere('load', 'like', $like)
                    ->orWhereHas('customer', function ($q) use ($like) {
                        $q->where('name', 'like', $like);
                    })
                    ->orWhereHas('consignee', function ($q) use ($like) {
                        $q->where('company', 'like', $like);
                    })
                    ->orWhereHas('industrySector', function ($q) use ($like) {
                        $q->where('name', 'like', $like);
                    })
                    ->orWhereHas('orderCosts', function ($q) use ($like) {
                        $q->where('moda', 'like', $like)
                            ->orWhere('vendor_plate_number', 'like', $like)
                            ->orWhere('vendor_driver_name', 'like', $like)
                            ->orWhereHas('vendor', function ($v) use ($like) {
                                $v->where('company', 'like', $like);
                            });
                    });
            });
        }

        // Status filter
        if ($statusFilter !== '') {
            $ordersQuery->where('status', $statusFilter);
        }

        // Route type filter
        if ($routeFilter !== '') {
            $ordersQuery->where('route_type', $routeFilter);
        }

        $orders = $ordersQuery->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $orders->through(function (Order $order) {
            $schedule = $order->orderSchedule;
            $order->setAttribute('etd_est', $schedule?->etd_est?->toDateTimeString());
            $order->setAttribute('etd_act', $schedule?->etd_act?->toDateTimeString());
            $order->setAttribute('eta_est', $schedule?->eta_est?->toDateTimeString());
            $order->setAttribute('eta_act', $schedule?->eta_act?->toDateTimeString());
            $order->setAttribute('origin', $schedule?->origin);
            $order->setAttribute('destination', $schedule?->destination);
            $order->setAttribute('description', $schedule?->description);
            $order->setAttribute('etd', $schedule?->etd_est?->toDateTimeString());
            $order->setAttribute('eta', $schedule?->eta_est?->toDateTimeString());

            return $order;
        });

        // Calculate statistics for all orders (not paginated)
        // Get total cost from order costs with their details
        $totalCost = OrderCost::with('orderCostDetails')
            ->get()
            ->sum(function ($orderCost) {
                return $orderCost->orderCostDetails->sum('amount') ?? 0;
            });

        $statistics = [
            'total_orders' => Order::count(),
            'total_sales' => Order::sum('sales_amount'),
            'total_cost' => $totalCost,
            'delivery_order' => Order::where('status', 'delivery_order')->count(),
            'pick_up' => Order::where('status', 'pick_up')->count(),
            'on_going' => Order::where('status', 'on_going')->count(),
            'delivered' => Order::where('status', 'delivered')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
        ];

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
                'status' => $statusFilter,
                'route_type' => $routeFilter,
            ],
            'statistics' => $statistics,
        ]);
    }

    /**
     * Export orders to Excel based on current filters.
     */
    public function export(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $statusFilter = (string) $request->get('status', '');
        $routeFilter = (string) $request->get('route_type', '');

        $ordersQuery = Order::with([
            'customer',
            'consignee',
            'industrySector',
            'orderCosts.orderCostDetails',
            'orderSchedule',
        ]);

        // Apply same filters as index
        if ($search !== '') {
            $ordersQuery->where(function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where('order_number', 'like', $like)
                    ->orWhere('route_type', 'like', $like)
                    ->orWhereHas('orderSchedule', function ($q) use ($like) {
                        $q->where('origin', 'like', $like)
                            ->orWhere('destination', 'like', $like)
                            ->orWhere('description', 'like', $like);
                    })
                    ->orWhere('load', 'like', $like)
                    ->orWhereHas('customer', function ($q) use ($like) {
                        $q->where('name', 'like', $like);
                    })
                    ->orWhereHas('consignee', function ($q) use ($like) {
                        $q->where('company', 'like', $like);
                    })
                    ->orWhereHas('industrySector', function ($q) use ($like) {
                        $q->where('name', 'like', $like);
                    })
                    ->orWhereHas('orderCosts', function ($q) use ($like) {
                        $q->where('moda', 'like', $like)
                            ->orWhere('vendor_plate_number', 'like', $like)
                            ->orWhere('vendor_driver_name', 'like', $like)
                            ->orWhereHas('vendor', function ($v) use ($like) {
                                $v->where('company', 'like', $like);
                            });
                    });
            });
        }

        if ($statusFilter !== '') {
            $ordersQuery->where('status', $statusFilter);
        }

        if ($routeFilter !== '') {
            $ordersQuery->where('route_type', $routeFilter);
        }

        $fileName = 'orders_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new OrdersExport($ordersQuery), $fileName);
    }

    /**
     * Show the form for creating a new order.
     */
    public function create(): Response
    {
        $customers = Customer::orderBy('name')->get();
        $consignees = Consignee::orderBy('company')->get();
        $industrySectors = IndustrySector::orderBy('name')->get();
        $vendors = Vendor::orderBy('company')->get();
        $fleets = Fleet::with('fleetType')->orderBy('plate_number')->get();
        $drivers = Driver::orderBy('name')->get();

        return Inertia::render('Orders/Create', [
            'customers' => $customers,
            'consignees' => $consignees,
            'industrySectors' => $industrySectors,
            'vendors' => $vendors,
            'fleets' => $fleets,
            'drivers' => $drivers,
        ]);
    }

    /**
     * Generate next order number based on current date.
     */
    public function generateOrderNumber(Request $request)
    {
        $today = now()->format('Ymd'); // Format: YYYYMMDD
        $prefix = "ORD-{$today}-";

        // Get the last order number with today's prefix
        $lastOrder = Order::where('order_number', 'like', "{$prefix}%")
            ->orderBy('order_number', 'desc')
            ->first();

        if ($lastOrder) {
            // Extract the sequence number from last order
            $lastSequence = (int) substr($lastOrder->order_number, -3);
            $nextSequence = $lastSequence + 1;
        } else {
            // First order for today
            $nextSequence = 1;
        }

        // Format sequence as 3-digit number (001, 002, etc.)
        $sequence = str_pad($nextSequence, 3, '0', STR_PAD_LEFT);
        $orderNumber = "{$prefix}{$sequence}";

        return response()->json([
            'order_number' => $orderNumber,
        ]);
    }

    /**
     * Store a newly created order.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_number' => 'required|string|max:255|unique:orders',
            'customer_id' => 'required|exists:customers,id',
            'consignee_id' => 'nullable|exists:consignees,id',
            'industry_sector_id' => 'required|exists:industry_sectors,id',
            'industry_sector_notes' => 'nullable|string|max:255',
            'route_type' => 'required|in:one_way,round_trip,daily',
            'route_notes' => 'nullable|string|max:255',
            'load' => 'required|string|max:255',
            'load_notes' => 'nullable|string',
            'sales_amount' => 'required|numeric|min:0',
            'etd_est' => 'required|date',
            'etd_act' => 'nullable|date',
            'eta_est' => 'required|date|after_or_equal:etd_est',
            'eta_act' => 'nullable|date',
            'origin' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order_costs' => 'nullable|array',
            'order_costs.*.moda' => 'required|string|max:255',
            'order_costs.*.type_unit' => 'nullable|string|max:255',
            'order_costs.*.type' => 'required|in:vendor,fleet',
            'order_costs.*.vendor_id' => 'required_if:order_costs.*.type,vendor|nullable|exists:vendors,id',
            'order_costs.*.vendor_plate_number' => 'required_if:order_costs.*.type,vendor|nullable|string|max:255',
            'order_costs.*.vendor_driver_name' => 'required_if:order_costs.*.type,vendor|nullable|string|max:255',
            'order_costs.*.fleet_id' => 'required_if:order_costs.*.type,fleet|nullable|exists:fleets,id',
            'order_costs.*.driver_id' => 'required_if:order_costs.*.type,fleet|nullable|exists:drivers,id',
            'order_costs.*.description' => 'nullable|string',
            'order_costs.*.order_cost_details' => 'nullable|array',
            'order_costs.*.order_cost_details.*.name' => 'required|string|max:255',
            'order_costs.*.order_cost_details.*.amount' => 'required|numeric|min:0',
            'order_costs.*.order_cost_details.*.description' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*.file' => 'nullable|file|max:10240', // 10MB max, nullable for existing files
            'attachments.*.type' => 'required_with:attachments.*.file|in:image,video,document',
            'attachments.*.description' => 'nullable|string',
        ], [
            // Custom error messages
            'order_number.required' => 'Order number is required.',
            'order_number.unique' => 'This order number already exists.',
            'customer_id.required' => 'Please select a customer.',
            'customer_id.exists' => 'Selected customer is invalid.',
            'consignee_id.exists' => 'Selected consignee is invalid.',
            'industry_sector_id.required' => 'Please select an industry sector.',
            'industry_sector_id.exists' => 'Selected industry sector is invalid.',
            'route_type.required' => 'Please select a route type.',
            'route_type.in' => 'Invalid route type selected.',
            'load.required' => 'Load type is required.',
            'etd_est.required' => 'ETD Estimate is required.',
            'etd_est.date' => 'ETD Estimate must be a valid datetime.',
            'eta_est.required' => 'ETA Estimate (SLA) is required.',
            'eta_est.date' => 'ETA Estimate must be a valid datetime.',
            'eta_est.after_or_equal' => 'ETA Estimate must be after or equal to ETD Estimate.',
            'origin.required' => 'Origin location is required.',
            'destination.required' => 'Destination location is required.',
            'order_costs.*.moda.required' => 'Moda is required for each cost.',
            'order_costs.*.type.required' => 'Cost type is required.',
            'order_costs.*.type.in' => 'Invalid cost type selected.',
            'order_costs.*.vendor_id.required_if' => 'Vendor is required when type is vendor.',
            'order_costs.*.vendor_id.exists' => 'Selected vendor is invalid.',
            'order_costs.*.vendor_plate_number.required_if' => 'Plate number is required when type is vendor.',
            'order_costs.*.vendor_driver_name.required_if' => 'Driver is required when type is vendor.',
            'order_costs.*.fleet_id.required_if' => 'Fleet is required when type is fleet.',
            'order_costs.*.fleet_id.exists' => 'Selected fleet is invalid.',
            'order_costs.*.driver_id.required_if' => 'Driver is required when type is fleet.',
            'order_costs.*.driver_id.exists' => 'Selected driver is invalid.',
            'order_costs.*.order_cost_details.*.name.required' => 'Cost detail name is required.',
            'order_costs.*.order_cost_details.*.amount.required' => 'Cost detail amount is required.',
            'order_costs.*.order_cost_details.*.amount.numeric' => 'Cost detail amount must be a number.',
            'order_costs.*.order_cost_details.*.amount.min' => 'Cost detail amount must be at least 0.',
            'attachments.*.file.file' => 'Must be a valid file.',
            'attachments.*.file.max' => 'File size must not exceed 10MB.',
            'attachments.*.type.required_with' => 'File type is required when a file is uploaded.',
            'attachments.*.type.in' => 'Invalid file type selected.',
        ]);

        $validated['created_by'] = Auth::id();
        $validated['status'] = 'delivery_order'; // Set default status
        $validated['payment_status'] = 'pending'; // Set default payment status

        $schedulePayload = [
            'etd_est' => $validated['etd_est'],
            'etd_act' => $validated['etd_act'] ?? null, // ETA Pool actual
            'eta_est' => $validated['eta_est'], // SLA estimate
            'eta_act' => $validated['eta_act'] ?? null,
            'origin' => $validated['origin'],
            'destination' => $validated['destination'],
            'description' => $validated['description'] ?? null,
        ];

        // Extract order_costs from validated data
        $orderCosts = $validated['order_costs'] ?? [];
        unset($validated['order_costs']);

        // Extract attachments from validated data
        $attachments = $validated['attachments'] ?? [];
        unset($validated['attachments']);

        unset($validated['etd_est'], $validated['etd_act'], $validated['eta_est'], $validated['eta_act'], $validated['origin'], $validated['destination'], $validated['description']);
        // Keep legacy nullable columns populated for backward compatibility.
        $validated['etd'] = date('Y-m-d', strtotime($schedulePayload['etd_est']));
        $validated['eta'] = date('Y-m-d', strtotime($schedulePayload['eta_est']));
        $validated['origin'] = $schedulePayload['origin'];
        $validated['destination'] = $schedulePayload['destination'];
        $validated['distance'] = 0;
        $validated['description'] = $schedulePayload['description'];

        $order = Order::create($validated);
        $order->orderSchedule()->create($schedulePayload);

        // Create order costs and their details
        foreach ($orderCosts as $orderCostData) {
            $orderCostDetails = $orderCostData['order_cost_details'] ?? [];
            unset($orderCostData['order_cost_details']);
            if (($orderCostData['type'] ?? null) === 'vendor') {
                $orderCostData['fleet_id'] = null;
                $orderCostData['driver_id'] = null;
            }
            if (($orderCostData['type'] ?? null) === 'fleet') {
                $orderCostData['vendor_plate_number'] = null;
                $orderCostData['vendor_driver_name'] = null;
            }

            $orderCost = $order->orderCosts()->create($orderCostData);

            // Create order cost details
            foreach ($orderCostDetails as $detailData) {
                $orderCost->orderCostDetails()->create($detailData);
            }
        }

        // Create order attachments
        foreach ($attachments as $attachmentData) {
            if (isset($attachmentData['file']) && $attachmentData['file']) {
                $file = $attachmentData['file'];
                $originalName = $file->getClientOriginalName();
                $fileName = time().'_'.$originalName;

                // Store file
                $file->storeAs('order-attachments', $fileName, 'public');

                $order->orderAttachments()->create([
                    'file' => $fileName,
                    'original_name' => $originalName,
                    'type' => $attachmentData['type'],
                    'description' => $attachmentData['description'] ?? null,
                ]);
            }
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order created successfully!');
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order): Response
    {
        $order->load([
            'customer',
            'consignee',
            'industrySector',
            'createdBy',
            'orderSchedule',
            'orderCosts.vendor',
            'orderCosts.fleet.fleetType',
            'orderCosts.driver',
            'orderCosts.orderCostDetails',
            'orderAttachments',
            'orderChargeCanceled',
        ]);

        return Inertia::render('Orders/Show', [
            'order' => $this->appendScheduleToOrder($order),
        ]);
    }

    /**
     * Show the form for editing the specified order.
     */
    public function edit(Order $order): Response
    {
        // Prevent editing delivered orders
        if ($order->status === 'delivered') {
            return back()->withErrors(['status' => 'Delivered orders cannot be edited.']);
        }

        $customers = Customer::orderBy('name')->get();
        $consignees = Consignee::orderBy('company')->get();
        $industrySectors = IndustrySector::orderBy('name')->get();
        $vendors = Vendor::orderBy('company')->get();
        $fleets = Fleet::with('fleetType')->orderBy('plate_number')->get();
        $drivers = Driver::orderBy('name')->get();

        // Load order with relationships
        $order->load([
            'orderSchedule',
            'orderCosts.vendor',
            'orderCosts.fleet',
            'orderCosts.orderCostDetails',
            'orderAttachments',
        ]);

        return Inertia::render('Orders/Edit', [
            'order' => $this->appendScheduleToOrder($order),
            'customers' => $customers,
            'consignees' => $consignees,
            'industrySectors' => $industrySectors,
            'vendors' => $vendors,
            'fleets' => $fleets,
            'drivers' => $drivers,
        ]);
    }

    /**
     * Update the specified order.
     */
    public function update(Request $request, Order $order)
    {
        // Block updates for delivered orders
        if ($order->status === 'delivered') {
            return back()->withErrors(['status' => 'Delivered orders cannot be updated.']);
        }

        $validated = $request->validate([
            'order_number' => 'required|string|max:255|unique:orders,order_number,'.$order->id,
            'customer_id' => 'required|exists:customers,id',
            'consignee_id' => 'nullable|exists:consignees,id',
            'industry_sector_id' => 'required|exists:industry_sectors,id',
            'industry_sector_notes' => 'nullable|string|max:255',
            'route_type' => 'required|in:one_way,round_trip,daily',
            'route_notes' => 'nullable|string|max:255',
            'load' => 'required|string|max:255',
            'load_notes' => 'nullable|string',
            'sales_amount' => 'required|numeric|min:0',
            'etd_est' => 'required|date',
            'etd_act' => 'nullable|date',
            'eta_est' => 'required|date|after_or_equal:etd_est',
            'eta_act' => 'nullable|date',
            'origin' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order_costs' => 'nullable|array',
            'order_costs.*.moda' => 'required|string|max:255',
            'order_costs.*.type_unit' => 'nullable|string|max:255',
            'order_costs.*.type' => 'required|in:vendor,fleet',
            'order_costs.*.vendor_id' => 'required_if:order_costs.*.type,vendor|nullable|exists:vendors,id',
            'order_costs.*.vendor_plate_number' => 'required_if:order_costs.*.type,vendor|nullable|string|max:255',
            'order_costs.*.vendor_driver_name' => 'required_if:order_costs.*.type,vendor|nullable|string|max:255',
            'order_costs.*.fleet_id' => 'required_if:order_costs.*.type,fleet|nullable|exists:fleets,id',
            'order_costs.*.driver_id' => 'required_if:order_costs.*.type,fleet|nullable|exists:drivers,id',
            'order_costs.*.description' => 'nullable|string',
            'order_costs.*.order_cost_details' => 'nullable|array',
            'order_costs.*.order_cost_details.*.name' => 'required|string|max:255',
            'order_costs.*.order_cost_details.*.amount' => 'required|numeric|min:0',
            'order_costs.*.order_cost_details.*.description' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*.file' => 'nullable|file|max:10240', // 10MB max, nullable for existing files
            'attachments.*.type' => 'required|in:image,video,document',
            'attachments.*.description' => 'nullable|string',
        ], [
            // Custom error messages
            'order_number.required' => 'Order number is required.',
            'order_number.unique' => 'This order number already exists.',
            'customer_id.required' => 'Please select a customer.',
            'customer_id.exists' => 'Selected customer is invalid.',
            'consignee_id.exists' => 'Selected consignee is invalid.',
            'industry_sector_id.required' => 'Please select an industry sector.',
            'industry_sector_id.exists' => 'Selected industry sector is invalid.',
            'route_type.required' => 'Please select a route type.',
            'route_type.in' => 'Invalid route type selected.',
            'load.required' => 'Load type is required.',
            'etd_est.required' => 'ETD Estimate is required.',
            'etd_est.date' => 'ETD Estimate must be a valid datetime.',
            'eta_est.required' => 'ETA Estimate (SLA) is required.',
            'eta_est.date' => 'ETA Estimate must be a valid datetime.',
            'eta_est.after_or_equal' => 'ETA Estimate must be after or equal to ETD Estimate.',
            'origin.required' => 'Origin location is required.',
            'destination.required' => 'Destination location is required.',
            'order_costs.*.moda.required' => 'Moda is required for each cost.',
            'order_costs.*.type.required' => 'Cost type is required.',
            'order_costs.*.type.in' => 'Invalid cost type selected.',
            'order_costs.*.vendor_id.required_if' => 'Vendor is required when type is vendor.',
            'order_costs.*.vendor_id.exists' => 'Selected vendor is invalid.',
            'order_costs.*.vendor_plate_number.required_if' => 'Plate number is required when type is vendor.',
            'order_costs.*.vendor_driver_name.required_if' => 'Driver is required when type is vendor.',
            'order_costs.*.fleet_id.required_if' => 'Fleet is required when type is fleet.',
            'order_costs.*.fleet_id.exists' => 'Selected fleet is invalid.',
            'order_costs.*.driver_id.required_if' => 'Driver is required when type is fleet.',
            'order_costs.*.driver_id.exists' => 'Selected driver is invalid.',
            'order_costs.*.order_cost_details.*.name.required' => 'Cost detail name is required.',
            'order_costs.*.order_cost_details.*.amount.required' => 'Cost detail amount is required.',
            'order_costs.*.order_cost_details.*.amount.numeric' => 'Cost detail amount must be a number.',
            'order_costs.*.order_cost_details.*.amount.min' => 'Cost detail amount must be at least 0.',
            'attachments.*.file.required' => 'File is required for each attachment.',
            'attachments.*.file.file' => 'Must be a valid file.',
            'attachments.*.file.max' => 'File size must not exceed 10MB.',
            'attachments.*.type.required' => 'File type is required.',
            'attachments.*.type.in' => 'Invalid file type selected.',
        ]);

        // Extract order_costs from validated data
        $schedulePayload = [
            'etd_est' => $validated['etd_est'],
            'etd_act' => $validated['etd_act'] ?? null,
            'eta_est' => $validated['eta_est'],
            'eta_act' => $validated['eta_act'] ?? null,
            'origin' => $validated['origin'],
            'destination' => $validated['destination'],
            'description' => $validated['description'] ?? null,
        ];

        $orderCosts = $validated['order_costs'] ?? [];
        unset($validated['order_costs']);

        // Extract attachments from validated data
        $attachments = $validated['attachments'] ?? [];
        unset($validated['attachments']);

        unset($validated['etd_est'], $validated['etd_act'], $validated['eta_est'], $validated['eta_act'], $validated['origin'], $validated['destination'], $validated['description']);
        $validated['etd'] = date('Y-m-d', strtotime($schedulePayload['etd_est']));
        $validated['eta'] = date('Y-m-d', strtotime($schedulePayload['eta_est']));
        $validated['origin'] = $schedulePayload['origin'];
        $validated['destination'] = $schedulePayload['destination'];
        $validated['distance'] = 0;
        $validated['description'] = $schedulePayload['description'];

        $order->update($validated);
        $order->orderSchedule()->updateOrCreate(
            ['order_id' => $order->id],
            $schedulePayload
        );

        // Delete existing order costs and all their related data
        // Get all existing order costs with their relationships
        $existingOrderCosts = $order->orderCosts()->with([
            'orderCostDetails',
        ])->get();

        // Delete all related data first to avoid foreign key constraint violations
        foreach ($existingOrderCosts as $existingOrderCost) {
            // Delete order_cost_details
            $existingOrderCost->orderCostDetails()->delete();
        }

        // Then delete the order_costs (all foreign key constraints should be satisfied now)
        $order->orderCosts()->delete();

        // Create new order costs and their details
        foreach ($orderCosts as $orderCostData) {
            $orderCostDetails = $orderCostData['order_cost_details'] ?? [];
            unset($orderCostData['order_cost_details']);
            if (($orderCostData['type'] ?? null) === 'vendor') {
                $orderCostData['fleet_id'] = null;
                $orderCostData['driver_id'] = null;
            }
            if (($orderCostData['type'] ?? null) === 'fleet') {
                $orderCostData['vendor_plate_number'] = null;
                $orderCostData['vendor_driver_name'] = null;
            }

            $orderCost = $order->orderCosts()->create($orderCostData);

            // Create order cost details
            foreach ($orderCostDetails as $detailData) {
                $orderCost->orderCostDetails()->create($detailData);
            }
        }

        // Handle order attachments - delete all and recreate
        // Delete existing order attachments
        $order->orderAttachments()->delete();

        // Create new order attachments
        foreach ($attachments as $attachmentData) {
            if (isset($attachmentData['file']) && $attachmentData['file']) {
                // New file uploaded
                $file = $attachmentData['file'];
                $originalName = $file->getClientOriginalName();
                $fileName = time().'_'.$originalName;

                // Store file
                $file->storeAs('order-attachments', $fileName, 'public');

                $order->orderAttachments()->create([
                    'file' => $fileName,
                    'original_name' => $originalName,
                    'type' => $attachmentData['type'],
                    'description' => $attachmentData['description'] ?? null,
                ]);
            } elseif (isset($attachmentData['existing_file']) && ! empty($attachmentData['existing_file'])) {
                // Keep existing file (no new file uploaded, but file exists in database)
                $order->orderAttachments()->create([
                    'file' => $attachmentData['existing_file'],
                    'original_name' => $attachmentData['original_name'] ?? '',
                    'type' => $attachmentData['type'],
                    'description' => $attachmentData['description'] ?? null,
                ]);
            }
            // Skip if no file and no existing_file (shouldn't happen, but handle gracefully)
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order updated successfully!');
    }

    /**
     * Update schedule fields directly from Orders index dialog.
     */
    /**
     * Update order status arbitrarily.
     */
    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:delivery_order,pick_up,on_going,delivered,cancelled',
        ]);

        // If status is being set to delivered, we could add specific logic here if needed
        // but for now we just update.
        
        $order->update([
            'status' => $validated['status'],
        ]);

        return back()->with('success', 'Order status updated successfully!');
    }

    public function updateSchedule(Request $request, Order $order)
    {
        if ($order->status === 'delivered') {
            return back()->withErrors(['status' => 'Delivered orders cannot be updated.']);
        }

        $validated = $request->validate([
            'etd_est' => 'required|date',
            'etd_act' => 'nullable|date',
            'eta_est' => 'required|date|after_or_equal:etd_est',
            'eta_act' => 'nullable|date',
            'origin' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $order->orderSchedule()->updateOrCreate(
            ['order_id' => $order->id],
            [
                'etd_est' => $validated['etd_est'],
                'etd_act' => $validated['etd_act'] ?? null,
                'eta_est' => $validated['eta_est'],
                'eta_act' => $validated['eta_act'] ?? null,
                'origin' => $validated['origin'],
                'destination' => $validated['destination'],
                'description' => $validated['description'] ?? null,
            ]
        );

        // Keep legacy columns populated for compatibility.
        $order->update([
            'etd' => date('Y-m-d', strtotime($validated['etd_est'])),
            'eta' => date('Y-m-d', strtotime($validated['eta_est'])),
            'origin' => $validated['origin'],
            'destination' => $validated['destination'],
            'description' => $validated['description'] ?? null,
            'distance' => $order->distance ?? 0,
        ]);

        return back()->with('success', 'Schedule updated successfully!');
    }

    /**
     * Remove the specified order.
     */
    public function destroy(Order $order)
    {
        $order->delete();

        return redirect()->route('orders.index')
            ->with('success', 'Order deleted successfully!');
    }

    /**
     * Forward order status to next status.
     */
    public function forward(Request $request, Order $order)
    {
        // Determine next status based on current status
        $nextStatus = '';
        if ($order->status === 'delivery_order') {
            $nextStatus = 'pick_up';
        } elseif ($order->status === 'pick_up') {
            $nextStatus = 'on_going';
        } else {
            return back()->withErrors(['status' => 'Order cannot be forwarded from current status.']);
        }

        // Update the order status
        $order->update([
            'status' => $nextStatus,
        ]);

        $statusNames = [
            'delivery_order' => 'Delivery Order',
            'pick_up' => 'Pick Up',
            'on_going' => 'On Going',
            'delivered' => 'Delivered',
        ];

        return back()->with('success', "Order forwarded to {$statusNames[$nextStatus]} successfully!");
    }

    /**
     * Complete order status from on_going to delivered.
     */
    public function complete(Request $request, Order $order)
    {
        // Validate that the order is in on_going status
        if ($order->status !== 'on_going') {
            return back()->withErrors(['status' => 'Only on going orders can be completed.']);
        }

        // Update the order status
        $order->update([
            'status' => 'delivered',
        ]);

        return back()->with('success', 'Order marked as Delivered successfully!');
    }

    /**
     * Cancel order status to cancelled.
     */
    public function cancel(Request $request, Order $order)
    {
        // Validate that the order is not already cancelled or delivered
        if ($order->status === 'cancelled') {
            return back()->withErrors(['status' => 'Order is already cancelled.']);
        }

        if ($order->status === 'delivered') {
            return back()->withErrors(['status' => 'Cannot cancel delivered orders.']);
        }

        // Update the order status
        $order->update([
            'status' => 'cancelled',
        ]);

        // Create order charge canceled if charge amount is provided
        if ($request->has('charge_amount') && $request->charge_amount) {
            $order->orderChargeCanceled()->create([
                'name' => 'Cancellation Fee',
                'description' => 'Fee for order cancellation',
                'amount' => $request->charge_amount,
            ]);
        }

        return back()->with('success', 'Order cancelled successfully!');
    }
}
