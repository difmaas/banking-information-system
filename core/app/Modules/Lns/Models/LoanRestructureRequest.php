<?php

namespace App\Modules\Lns\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanRestructureRequest extends Model
{
    protected $fillable = [
        'loan_id',
        'type',
        'new_tenor_months',
        'new_interest_rate',
        'reason',
        'status',
        'requested_by',
        'approved_by',
        'rejection_reason',
        'processed_at',
    ];

    protected $casts = [
        'new_tenor_months' => 'integer',
        'new_interest_rate' => 'decimal:2',
        'processed_at' => 'datetime',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
