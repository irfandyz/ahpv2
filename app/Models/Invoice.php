<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'invoice_number',
        'date',
        'customer_id',
        'total_amount',
        'type',
        'status',
        'due_date',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'date' => 'date',
        'due_date' => 'integer',
        'total_amount' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the customer that owns the invoice.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the invoice orders for the invoice.
     */
    public function invoiceOrders(): HasMany
    {
        return $this->hasMany(InvoiceOrder::class);
    }

    /**
     * Get the invoice debits for the invoice.
     */
    public function invoiceDebits(): HasMany
    {
        return $this->hasMany(InvoiceDebit::class)->orderByDesc('date')->orderByDesc('id');
    }

    public function getTotalPaidAttribute(): int
    {
        return (int) $this->invoiceDebits()->sum('amount');
    }

    public function getRemainingAmountAttribute(): int
    {
        return max(0, (int) $this->total_amount - $this->total_paid);
    }

    /**
     * Get the orders through invoice orders.
     */
    public function orders()
    {
        return $this->belongsToMany(Order::class, 'invoice_orders')
            ->withPivot(['amount', 'unit', 'description'])
            ->withTimestamps();
    }

    /**
     * Scope a query to only include pending invoices.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include paid invoices.
     */
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    /**
     * Scope a query to only include partially paid invoices.
     */
    public function scopePartiallyPaid($query)
    {
        return $query->where('status', 'partially_paid');
    }

    /**
     * Scope a query to only include cash invoices.
     */
    public function scopeCash($query)
    {
        return $query->where('type', 'cash');
    }

    /**
     * Scope a query to only include term of payment invoices.
     */
    public function scopeTermOfPayment($query)
    {
        return $query->where('type', 'term_of_payment');
    }
}
