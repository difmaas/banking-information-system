<?php

namespace App\Modules\Lns\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanRestructure extends Model
{
    protected $fillable = [
        'loan_id',
        'type',
        'old_tenor_months',
        'new_tenor_months',
        'old_interest_rate',
        'new_interest_rate',
        'old_outstanding',
        'new_outstanding',
        'reason',
        'approved_by',
        'restructured_at',
    ];

    protected $casts = [
        'old_tenor_months' => 'integer',
        'new_tenor_months' => 'integer',
        'old_interest_rate' => 'decimal:2',
        'new_interest_rate' => 'decimal:2',
        'old_outstanding' => 'decimal:2',
        'new_outstanding' => 'decimal:2',
        'restructured_at' => 'datetime',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
