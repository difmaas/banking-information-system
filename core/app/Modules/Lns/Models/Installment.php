<?php

namespace App\Modules\Lns\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Installment extends Model
{
    protected $fillable = [
        'loan_id',
        'number',
        'due_date',
        'amount',
        'principal',
        'interest',
        'paid_principal',
        'paid_interest',
        'paid_penalty',
        'penalty_outstanding',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'number' => 'integer',
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'principal' => 'decimal:2',
        'interest' => 'decimal:2',
        'paid_principal' => 'decimal:2',
        'paid_interest' => 'decimal:2',
        'paid_penalty' => 'decimal:2',
        'penalty_outstanding' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function penalties(): HasMany
    {
        return $this->hasMany(LoanPenalty::class);
    }

    public function remainingPrincipal(): float
    {
        return max(0, round((float) $this->principal - (float) $this->paid_principal, 2));
    }

    public function remainingInterest(): float
    {
        return max(0, round((float) $this->interest - (float) $this->paid_interest, 2));
    }

    public function remainingAmount(): float
    {
        return round($this->remainingPrincipal() + $this->remainingInterest(), 2);
    }

    public function totalOutstanding(): float
    {
        return round($this->remainingAmount() + (float) $this->penalty_outstanding, 2);
    }

    public function isFullyPaid(): bool
    {
        return $this->remainingAmount() <= 0.001 && (float) $this->penalty_outstanding <= 0.001;
    }
}
