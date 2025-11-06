<?php

namespace App\Http\Controllers;

use App\Models\VendorOrderCredit;
use App\Models\VendorOrderCreditCostOrder;
use App\Models\VendorOrderCreditDetail;
use App\Models\OrderCost;
use App\Models\OrderCostDetail;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class VendorOrderCreditController extends Controller
{
    /**
     * Display a listing of vendor order credits.
     */
    public function index(Request $request): Response
    {
        $perPage = $request->get('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50]) ? (int) $perPage : 15;
        $search = trim((string) $request->get('search', ''));
        $status = $request->get('status', '');
        $vendorId = $request->get('vendor_id', '');
        
        // Get vendors for filter
        $vendors = Vendor::orderBy('company')->get();
        
        $query = VendorOrderCredit::with(['createdBy', 'vendorOrderCreditCostOrders.orderCost.vendor', 'vendorOrderCreditDetails']);

        if ($search !== '' && $search !== null) {
            $query->where(function ($q) use ($search) {
                $like = "%{$search}%";
                $q->where('invoice_number', 'like', $like);
            });
        }

        if ($status !== '' && $status !== null) {
            $query->where('status', $status);
        }

        // Filter by vendor
        if ($vendorId !== '' && $vendorId !== '0' && $vendorId !== null) {
            $query->whereHas('vendorOrderCreditCostOrders', function ($q) use ($vendorId) {
                $q->whereHas('orderCost', function ($q2) use ($vendorId) {
                    $q2->where('vendor_id', $vendorId);
                });
            });
        }

        $vendorOrderCredits = $query->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        // Calculate financial totals from ALL data (not just paginated)
        // Use the same query but without pagination to get totals
        $totalCostQuery = VendorOrderCredit::query();
        
        if ($search !== '' && $search !== null) {
            $totalCostQuery->where(function ($q) use ($search) {
                $like = "%{$search}%";
                $q->where('invoice_number', 'like', $like);
            });
        }

        if ($status !== '' && $status !== null) {
            $totalCostQuery->where('status', $status);
        }

        if ($vendorId !== '' && $vendorId !== '0' && $vendorId !== null) {
            $totalCostQuery->whereHas('vendorOrderCreditCostOrders', function ($q) use ($vendorId) {
                $q->whereHas('orderCost', function ($q2) use ($vendorId) {
                    $q2->where('vendor_id', $vendorId);
                });
            });
        }

        // Calculate total cost from all matching records
        $totalCost = $totalCostQuery->sum('total_cost');

        // Calculate total paid from all approved payment details
        $totalPaid = VendorOrderCreditDetail::whereHas('vendorOrderCredit', function ($q) use ($search, $status, $vendorId) {
            if ($search !== '' && $search !== null) {
                $like = "%{$search}%";
                $q->where('invoice_number', 'like', $like);
            }
            if ($status !== '' && $status !== null) {
                $q->where('status', $status);
            }
            if ($vendorId !== '' && $vendorId !== '0' && $vendorId !== null) {
                $q->whereHas('vendorOrderCreditCostOrders', function ($q2) use ($vendorId) {
                    $q2->whereHas('orderCost', function ($q3) use ($vendorId) {
                        $q3->where('vendor_id', $vendorId);
                    });
                });
            }
        })->whereNotNull('approved_at')->sum('amount');

        // Total outstanding = total cost - total paid
        $totalOutstanding = $totalCost - $totalPaid;

        return Inertia::render('VendorOrderCredits/Index', [
            'vendorOrderCredits' => $vendorOrderCredits,
            'vendors' => $vendors,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'vendor_id' => $vendorId,
                'per_page' => $perPage,
            ],
            'financialSummary' => [
                'total_cost' => $totalCost,
                'total_paid' => $totalPaid,
                'total_outstanding' => $totalOutstanding,
            ],
        ]);
    }

    /**
     * Show the form for creating a new vendor order credit.
     */
    public function create(Request $request): Response
    {
        $vendorId = $request->get('vendor_id');
        $search = trim((string) $request->get('search', ''));
        
        // Convert empty string to null
        if ($vendorId === '' || $vendorId === '0') {
            $vendorId = null;
        }

        // Get vendors for filter
        $vendors = Vendor::orderBy('company')->get();

        // Get order costs with type vendor that haven't been used in vendor order credits
        $query = OrderCost::where('type', 'vendor')
            ->whereDoesntHave('vendorOrderCreditCostOrders')
            ->with(['vendor', 'orderCostDetails', 'order.customer']);

        // Filter by order status - only delivered and on_going
        $query->whereHas('order', function ($q) {
            $q->whereIn('status', ['delivered', 'on_going']);
        });

        // Filter by vendor (only if vendor_id is provided and not empty)
        if ($vendorId) {
            $query->where('vendor_id', $vendorId);
        }

        // Search by order number
        if ($search !== '' && $search !== null) {
            $query->whereHas('order', function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%");
            });
        }

        $orderCosts = $query->get()
            ->map(function ($orderCost) {
                return [
                    'id' => $orderCost->id,
                    'vendor' => $orderCost->vendor,
                    'order' => $orderCost->order,
                    'moda' => $orderCost->moda,
                    'type_unit' => $orderCost->type_unit,
                    'description' => $orderCost->description,
                    'total_cost' => $orderCost->orderCostDetails ? $orderCost->orderCostDetails->sum('amount') : 0,
                    'order_cost_details' => $orderCost->orderCostDetails,
                ];
            })
            ->filter(function ($orderCost) {
                return $orderCost['order'] && $orderCost['vendor'];
            })
            ->values();

        return Inertia::render('VendorOrderCredits/Create', [
            'orderCosts' => $orderCosts,
            'vendors' => $vendors,
            'filters' => [
                'vendor_id' => $vendorId ?? '',
                'search' => $search,
            ],
        ]);
    }

    /**
     * Store a newly created vendor order credit.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_cost_ids' => 'required|array|min:1',
            'order_cost_ids.*' => 'required|exists:order_costs,id',
        ]);

        return DB::transaction(function () use ($validated) {
            // Get the order costs
            $orderCosts = OrderCost::whereIn('id', $validated['order_cost_ids'])
                ->with(['vendor', 'orderCostDetails'])
                ->get();

            // Validate that all order costs have the same vendor
            $vendorIds = $orderCosts->pluck('vendor_id')->unique();
            if ($vendorIds->count() > 1) {
                return back()->withErrors(['order_cost_ids' => 'Semua order cost harus memiliki vendor yang sama.']);
            }

            // Generate invoice number
            $invoiceNumber = $this->generateInvoiceNumber();

            // Calculate total cost
            $totalCost = $orderCosts->sum(function ($orderCost) {
                return $orderCost->orderCostDetails->sum('amount');
            });

            // Create vendor order credit
            $vendorOrderCredit = VendorOrderCredit::create([
                'invoice_number' => $invoiceNumber,
                'total_cost' => $totalCost,
                'created_by' => Auth::id(),
                'status' => 'unpaid',
            ]);

            // Create vendor order credit cost orders
            foreach ($orderCosts as $orderCost) {
                $orderCostTotal = $orderCost->orderCostDetails->sum('amount');
                
                VendorOrderCreditCostOrder::create([
                    'vendor_order_credit_id' => $vendorOrderCredit->id,
                    'order_cost_id' => $orderCost->id,
                    'total_cost' => $orderCostTotal,
                ]);
            }

            return redirect()->route('vendor-order-credits.index')
                ->with('success', 'Vendor Order Credit berhasil dibuat.');
        });
    }

    /**
     * Display the specified vendor order credit.
     */
    public function show(VendorOrderCredit $vendorOrderCredit): Response
    {
        $vendorOrderCredit->load([
            'createdBy',
            'vendorOrderCreditCostOrders.orderCost.vendor',
            'vendorOrderCreditCostOrders.orderCost.order.customer',
            'vendorOrderCreditCostOrders.orderCost.order',
            'vendorOrderCreditCostOrders.orderCost.orderCostDetails',
            'vendorOrderCreditDetails.approvedBy',
        ]);

        return Inertia::render('VendorOrderCredits/Show', [
            'vendorOrderCredit' => $vendorOrderCredit,
        ]);
    }

    /**
     * Store a payment proposal for the vendor order credit.
     */
    public function storePaymentProposal(Request $request, VendorOrderCredit $vendorOrderCredit)
    {
        $validated = $request->validate([
            'description' => 'nullable|string',
            'date' => 'required|date',
            'amount' => 'required|integer|min:1',
            'file' => 'nullable|file|max:10240', // 10MB max
        ]);

        // Check if total payment amount doesn't exceed total cost
        // Calculate total paid (approved) and total pending (not approved yet)
        $totalPaid = $vendorOrderCredit->total_paid;
        $totalPending = $vendorOrderCredit->vendorOrderCreditDetails()
            ->whereNull('approved_at')
            ->sum('amount');
        
        // Max allowed amount = total cost - total paid - already pending amounts
        $maxAllowedAmount = $vendorOrderCredit->total_cost - $totalPaid - $totalPending;
        
        if ($validated['amount'] > $maxAllowedAmount) {
            return back()->withErrors([
                'amount' => "Jumlah pembayaran tidak boleh melebihi sisa tagihan yang tersedia (Rp " . number_format($maxAllowedAmount, 0, ',', '.') . ")."
            ]);
        }

        // Handle file upload
        $filePath = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filename = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('payment_proposals', $filename, 'public');
        }

        // Create payment detail
        VendorOrderCreditDetail::create([
            'vendor_order_credit_id' => $vendorOrderCredit->id,
            'description' => $validated['description'],
            'date' => $validated['date'],
            'amount' => $validated['amount'],
            'file' => $filePath,
        ]);

        // Update status to pending_approval
        $vendorOrderCredit->update(['status' => 'pending_approval']);

        return redirect()->route('vendor-order-credits.show', $vendorOrderCredit->id)
            ->with('success', 'Pengajuan pembayaran berhasil dibuat.');
    }

    /**
     * Update a payment proposal.
     */
    public function updatePaymentProposal(Request $request, VendorOrderCredit $vendorOrderCredit, VendorOrderCreditDetail $vendorOrderCreditDetail)
    {
        // Check if already approved
        if ($vendorOrderCreditDetail->isApproved()) {
            return back()->withErrors(['error' => 'Pembayaran yang sudah di-approve tidak bisa di-edit.']);
        }

        $validated = $request->validate([
            'description' => 'nullable|string',
            'date' => 'required|date',
            'amount' => 'required|integer|min:1',
            'file' => 'nullable|file|max:10240', // 10MB max
        ]);

        // Check if total payment amount doesn't exceed total cost
        // Calculate total paid (approved only)
        $totalPaid = $vendorOrderCredit->total_paid;
        
        // Calculate total pending without current proposal (exclude the one we're editing)
        $totalPendingWithoutCurrent = $vendorOrderCredit->vendorOrderCreditDetails()
            ->where('id', '!=', $vendorOrderCreditDetail->id)
            ->whereNull('approved_at')
            ->sum('amount');
        
        // Max allowed amount = total cost - total paid - other pending amounts
        $maxAllowedAmount = $vendorOrderCredit->total_cost - $totalPaid - $totalPendingWithoutCurrent;
        
        if ($validated['amount'] > $maxAllowedAmount) {
            return back()->withErrors([
                'amount' => "Jumlah pembayaran tidak boleh melebihi sisa tagihan yang tersedia (Rp " . number_format($maxAllowedAmount, 0, ',', '.') . ")."
            ]);
        }

        // Handle file upload if new file is provided
        $filePath = $vendorOrderCreditDetail->file;
        if ($request->hasFile('file')) {
            // Delete old file if exists
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            
            $file = $request->file('file');
            $filename = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('payment_proposals', $filename, 'public');
        }

        // Update payment detail
        $vendorOrderCreditDetail->update([
            'description' => $validated['description'],
            'date' => $validated['date'],
            'amount' => $validated['amount'],
            'file' => $filePath,
        ]);

        return redirect()->route('vendor-order-credits.show', $vendorOrderCredit->id)
            ->with('success', 'Pengajuan pembayaran berhasil di-update.');
    }

    /**
     * Approve a payment proposal.
     */
    public function approvePayment(Request $request, VendorOrderCredit $vendorOrderCredit, VendorOrderCreditDetail $vendorOrderCreditDetail)
    {
        $validated = $request->validate([
            'approval_file' => 'nullable|file|max:10240', // 10MB max
            'approval_note' => 'nullable|string|max:1000', // Catatan approval
        ]);

        // Check if already approved
        if ($vendorOrderCreditDetail->isApproved()) {
            return back()->withErrors(['error' => 'Pembayaran ini sudah di-approve.']);
        }

        // Handle approval file upload
        $approvalFilePath = null;
        if ($request->hasFile('approval_file')) {
            $file = $request->file('approval_file');
            $filename = time() . '_' . $file->getClientOriginalName();
            $approvalFilePath = $file->storeAs('approval_files', $filename, 'public');
        }

        // Update payment detail with approval info
        $detailUpdateData = [
            'approved_by' => Auth::id(),
            'approval_file' => $approvalFilePath,
            'approved_at' => now(),
        ];
        
        // Add approval note to detail if provided
        if ($request->has('approval_note') && !empty($validated['approval_note'])) {
            $detailUpdateData['approval_note'] = $validated['approval_note'];
        }
        
        $vendorOrderCreditDetail->update($detailUpdateData);

        // Update vendor order credit status
        $updateData = [];

        // Check total paid amount
        $totalPaid = $vendorOrderCredit->fresh()->total_paid;
        $totalCost = $vendorOrderCredit->total_cost;

        // Update status based on payment
        if ($totalPaid >= $totalCost) {
            $updateData['status'] = 'paid';
        } else {
            $updateData['status'] = 'partially_paid';
        }

        // Update vendor order credit
        if (!empty($updateData)) {
            $vendorOrderCredit->update($updateData);
        }

        return redirect()->route('vendor-order-credits.show', $vendorOrderCredit->id)
            ->with('success', 'Pembayaran berhasil di-approve.');
    }

    /**
     * Delete a payment proposal.
     */
    public function deletePaymentProposal(VendorOrderCredit $vendorOrderCredit, VendorOrderCreditDetail $vendorOrderCreditDetail)
    {
        // Check if already approved
        if ($vendorOrderCreditDetail->isApproved()) {
            return back()->withErrors(['error' => 'Pembayaran yang sudah di-approve tidak bisa dihapus.']);
        }

        // Delete file if exists
        if ($vendorOrderCreditDetail->file && Storage::disk('public')->exists($vendorOrderCreditDetail->file)) {
            Storage::disk('public')->delete($vendorOrderCreditDetail->file);
        }

        // Delete payment detail
        $vendorOrderCreditDetail->delete();

        // Update status if no pending approvals
        $hasPendingApprovals = $vendorOrderCredit->vendorOrderCreditDetails()
            ->whereNull('approved_at')
            ->exists();

        if (!$hasPendingApprovals) {
            $totalPaid = $vendorOrderCredit->total_paid;
            if ($totalPaid >= $vendorOrderCredit->total_cost) {
                $vendorOrderCredit->update(['status' => 'paid']);
            } else if ($totalPaid > 0) {
                $vendorOrderCredit->update(['status' => 'partially_paid']);
            } else {
                $vendorOrderCredit->update(['status' => 'unpaid']);
            }
        }

        return redirect()->route('vendor-order-credits.show', $vendorOrderCredit->id)
            ->with('success', 'Pengajuan pembayaran berhasil dihapus.');
    }

    /**
     * Generate unique invoice number.
     */
    private function generateInvoiceNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = "VOC-{$date}-";

        // Get the last invoice number for today
        $lastInvoice = VendorOrderCredit::where('invoice_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastInvoice) {
            // Extract the number part
            $lastNumber = intval(substr($lastInvoice->invoice_number, -4));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }
}
