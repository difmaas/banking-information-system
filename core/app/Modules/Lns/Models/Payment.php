<?php

namespace App\Modules\Lns\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $fillable = [
        'loan_id',
        'teller_id',
        'installment_id',
        'amount',
        'principal_amount',
        'interest_amount',
        'penalty_amount',
        'advance_amount',
        'interest_receivable_amount',
        'type',
        'paid_at',
        'reference',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'principal_amount' => 'decimal:2',
        'interest_amount' => 'decimal:2',
        'penalty_amount' => 'decimal:2',
        'advance_amount' => 'decimal:2',
        'interest_receivable_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(Installment::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(PaymentReversal::class);
    }

    public function isReversed(): bool
    {
        return $this->reversal()->exists();
    }

    /**
     * @return array<int, int>
     */
    public function installmentNumbers(): array
    {
        $allocations = $this->relationLoaded('allocations')
            ? $this->allocations
            : $this->allocations()->with('installment')->get();

        return $allocations
            ->pluck('installment.number')
            ->filter(fn (mixed $number): bool => $number !== null)
            ->map(fn (mixed $number): int => (int) $number)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
