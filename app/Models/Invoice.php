<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'expedition_id',
        'invoice_number',
        'invoice_date',
        'revenue',
        'cost',
        'type_credit',
        'type_debit',
        'due_date_credit',
        'due_date_debit',
        'created_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'revenue' => 'integer',
        'cost' => 'integer',
        'due_date_credit' => 'integer',
        'due_date_debit' => 'integer',
    ];

    protected $appends = [
        // Formatted amounts
        'formatted_revenue',
        'formatted_cost',
        'formatted_profit',
        // Credit/Debit calculations
        'total_credits',
        'total_debits',
        'remaining_credit',
        'remaining_debit',
        'is_credit_paid',
        'is_debit_paid',
        'is_fully_paid',
        // Status labels
        'credit_status_badge',
        'debit_status_badge',
    ];

    /**
     * Get the expedition that owns the invoice.
     */
    public function expedition(): BelongsTo
    {
        return $this->belongsTo(Expedition::class);
    }

    /**
     * Get the user who created the invoice.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the invoice credits.
     */
    public function credits()
    {
        return $this->hasMany(InvoiceCredit::class);
    }

    /**
     * Get the invoice debits.
     */
    public function debits()
    {
        return $this->hasMany(InvoiceDebit::class);
    }

    // Removed old scopes that referred to single `type` field

    /**
     * Scope a query to only include fully paid invoices.
     */
    public function scopeFullyPaid($query)
    {
        return $query->whereHas('credits', function($q) {
            $q->selectRaw('SUM(amount) as total')
              ->havingRaw('total >= invoices.cost');
        })->whereHas('debits', function($q) {
            $q->selectRaw('SUM(amount) as total')
              ->havingRaw('total >= invoices.revenue');
        });
    }

    /**
     * Get the formatted revenue amount.
     */
    public function getFormattedRevenueAttribute(): string
    {
        return 'IDR ' . number_format($this->revenue ?? 0, 0, ',', '.');
    }

    /**
     * Get the formatted cost amount.
     */
    public function getFormattedCostAttribute(): string
    {
        return 'IDR ' . number_format($this->cost ?? 0, 0, ',', '.');
    }

    /**
     * Get total credits amount.
     */
    public function getTotalCreditsAttribute(): int
    {
        return $this->credits()->sum('amount');
    }

    /**
     * Get total debits amount.
     */
    public function getTotalDebitsAttribute(): int
    {
        return $this->debits()->sum('amount');
    }

    /**
     * Get remaining credit amount.
     */
    public function getRemainingCreditAttribute(): int
    {
        return max(0, ($this->cost ?? 0) - $this->total_credits);
    }

    /**
     * Get remaining debit amount.
     */
    public function getRemainingDebitAttribute(): int
    {
        return max(0, ($this->revenue ?? 0) - $this->total_debits);
    }

    /**
     * Check if credit is fully paid.
     */
    public function getIsCreditPaidAttribute(): bool
    {
        return $this->total_credits >= ($this->cost ?? 0);
    }

    /**
     * Check if debit is fully paid.
     */
    public function getIsDebitPaidAttribute(): bool
    {
        return $this->total_debits >= ($this->revenue ?? 0);
    }

    /**
     * Check if invoice is fully paid.
     */
    public function getIsFullyPaidAttribute(): bool
    {
        return $this->is_credit_paid && $this->is_debit_paid;
    }

    /**
     * Get the profit amount (revenue - cost).
     */
    public function getProfitAttribute(): int
    {
        return ($this->revenue ?? 0) - ($this->cost ?? 0);
    }

    /**
     * Get the formatted profit amount.
     */
    public function getFormattedProfitAttribute(): string
    {
        return 'IDR ' . number_format($this->profit, 0, ',', '.');
    }

    /**
     * Generate invoice number.
     */
    public static function generateInvoiceNumber(): string
    {
        $today = now()->format('Ymd');
        $sequence = static::whereDate('created_at', today())->count() + 1;
        return 'INV-' . $today . '-' . str_pad($sequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Get credit status badge color.
     */
    public function getCreditStatusBadgeAttribute(): string
    {
        return $this->is_credit_paid ? 'success' : 'warning';
    }

    /**
     * Get debit status badge color.
     */
    public function getDebitStatusBadgeAttribute(): string
    {
        return $this->is_debit_paid ? 'success' : 'warning';
    }
}