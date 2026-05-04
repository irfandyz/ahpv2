<?php

namespace App\Http\Controllers;

use App\Models\Overhead;
use App\Models\OverheadAttachment;
use App\Models\OverheadCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class OverheadController extends Controller
{
    public function analytics(Request $request): Response
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $baseQuery = Overhead::query()->with('category');

        if ($startDate) {
            $baseQuery->whereDate('date', '>=', $startDate);
        }

        if ($endDate) {
            $baseQuery->whereDate('date', '<=', $endDate);
        }

        $totalAmount = (clone $baseQuery)->sum('amount');
        $totalTransactions = (clone $baseQuery)->count();

        $monthlyTrend = (clone $baseQuery)
            ->selectRaw("DATE_FORMAT(date, '%Y-%m') as period, SUM(amount) as total")
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        $categoryDistribution = (clone $baseQuery)
            ->join('overhead_categories', 'overheads.overhead_category_id', '=', 'overhead_categories.id')
            ->selectRaw('overhead_categories.id, overhead_categories.name, overhead_categories.color, SUM(overheads.amount) as total, COUNT(overheads.id) as total_transactions')
            ->groupBy('overhead_categories.id', 'overhead_categories.name', 'overhead_categories.color')
            ->orderByDesc('total')
            ->get();

        return Inertia::render('Overheads/Analytics', [
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'summary' => [
                'total_amount' => $totalAmount,
                'total_transactions' => $totalTransactions,
            ],
            'monthly_trend' => $monthlyTrend,
            'category_distribution' => $categoryDistribution,
        ]);
    }

    public function index(Request $request): Response
    {
        $perPage = $request->get('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50]) ? (int) $perPage : 15;
        $search = trim((string) $request->get('search', ''));
        $categoryId = $request->get('category_id');
        $month = $request->get('month');
        $year = $request->get('year');

        $query = Overhead::with(['category', 'attachments', 'createdBy']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = "%{$search}%";
                $q->where('description', 'like', $like)
                    ->orWhereHas('category', function ($categoryQuery) use ($like) {
                        $categoryQuery->where('name', 'like', $like);
                    });
            });
        }

        if (! empty($categoryId)) {
            $query->where('overhead_category_id', $categoryId);
        }

        if (! empty($month) && is_numeric($month) && (int) $month >= 1 && (int) $month <= 12) {
            $query->whereMonth('date', (int) $month);
        }

        if (! empty($year) && is_numeric($year)) {
            $query->whereYear('date', (int) $year);
        }

        $overheads = $query->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $categories = OverheadCategory::where('is_active', true)->orderBy('name')->get();

        return Inertia::render('Overheads/Data', [
            'overheads' => $overheads,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'month' => $month,
                'year' => $year,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'overhead_category_id' => 'required|exists:overhead_categories,id',
            'amount' => 'required|integer|min:1',
            'expense_type' => 'required|in:cogs,opex',
            'description' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:10240|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $overhead = Overhead::create([
                'date' => $validated['date'],
                'overhead_category_id' => $validated['overhead_category_id'],
                'amount' => $validated['amount'],
                'expense_type' => $validated['expense_type'],
                'description' => $validated['description'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $this->storeAttachments($overhead, $request->file('attachments', []));
        });

        return redirect()->route('overheads.data')->with('success', 'Overhead berhasil ditambahkan.');
    }

    public function update(Request $request, Overhead $overhead)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'overhead_category_id' => 'required|exists:overhead_categories,id',
            'amount' => 'required|integer|min:1',
            'expense_type' => 'required|in:cogs,opex',
            'description' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:10240|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx',
            'deleted_attachment_ids' => 'nullable|array',
            'deleted_attachment_ids.*' => 'integer|exists:overhead_attachments,id',
        ]);

        DB::transaction(function () use ($validated, $request, $overhead) {
            $overhead->update([
                'date' => $validated['date'],
                'overhead_category_id' => $validated['overhead_category_id'],
                'amount' => $validated['amount'],
                'expense_type' => $validated['expense_type'],
                'description' => $validated['description'] ?? null,
            ]);

            $deletedIds = $validated['deleted_attachment_ids'] ?? [];
            if (! empty($deletedIds)) {
                $attachmentsToDelete = $overhead->attachments()->whereIn('id', $deletedIds)->get();
                foreach ($attachmentsToDelete as $attachment) {
                    if (Storage::disk('public')->exists($attachment->file_path)) {
                        Storage::disk('public')->delete($attachment->file_path);
                    }
                    $attachment->delete();
                }
            }

            $this->storeAttachments($overhead, $request->file('attachments', []));
        });

        return redirect()->route('overheads.data')->with('success', 'Overhead berhasil diperbarui.');
    }

    public function destroy(Overhead $overhead)
    {
        DB::transaction(function () use ($overhead) {
            foreach ($overhead->attachments as $attachment) {
                if (Storage::disk('public')->exists($attachment->file_path)) {
                    Storage::disk('public')->delete($attachment->file_path);
                }
            }

            $overhead->delete();
        });

        return redirect()->route('overheads.data')->with('success', 'Overhead berhasil dihapus.');
    }

    private function storeAttachments(Overhead $overhead, array $files): void
    {
        foreach ($files as $file) {
            $storedPath = $file->store('overhead_attachments', 'public');

            OverheadAttachment::create([
                'overhead_id' => $overhead->id,
                'file_path' => $storedPath,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }
    }
}
