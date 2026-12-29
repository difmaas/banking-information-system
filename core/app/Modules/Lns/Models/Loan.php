<?php

namespace App\Modules\Lns\Models;

use App\Modules\Cis\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Loan extends Model
{
    protected $fillable = [
        'customer_id',
        'loan_product_id',
        'disbursed_by',
        'amount',
        'tenor_months',
        'purpose',
        'interest_rate',
        'status',
        'outstanding',
        'accrued_interest',
        'penalty_outstanding',
        'advance_balance',
        'days_past_due',
        'collectibility',
        'provision_rate',
        'provision_amount',
        'provision_updated_on',
        'is_restructured',
        'last_accrued_on',
        'written_off_at',
        'applied_at',
        'approved_at',
        'disbursed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'outstanding' => 'decimal:2',
        'accrued_interest' => 'decimal:2',
        'penalty_outstanding' => 'decimal:2',
        'advance_balance' => 'decimal:2',
        'days_past_due' => 'integer',
        'provision_rate' => 'decimal:2',
        'provision_amount' => 'decimal:2',
        'provision_updated_on' => 'date',
        'is_restructured' => 'boolean',
        'last_accrued_on' => 'date',
        'written_off_at' => 'datetime',
        'applied_at' => 'datetime',
        'approved_at' => 'datetime',
        'disbursed_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(LoanProduct::class, 'loan_product_id');
    }

    public function akad(): HasOne
    {
        return $this->hasOne(Akad::class);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(LoanVerification::class);
    }

    public function analyses(): HasMany
    {
        return $this->hasMany(LoanAnalysis::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(LoanApproval::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function penalties(): HasMany
    {
        return $this->hasMany(LoanPenalty::class);
    }

    public function restructures(): HasMany
    {
        return $this->hasMany(LoanRestructure::class);
    }

    public function restructureRequests(): HasMany
    {
        return $this->hasMany(LoanRestructureRequest::class);
    }

    public function writeOffs(): HasMany
    {
        return $this->hasMany(LoanWriteOff::class);
    }

    public function writeOffRequests(): HasMany
    {
        return $this->hasMany(LoanWriteOffRequest::class);
    }

    public function collaterals(): HasMany
    {
        return $this->hasMany(LoanCollateral::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(LoanNotification::class);
    }
}
