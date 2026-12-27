<?php

namespace App\Modules\Lns\Models;

use App\Modules\Gls\Models\GlAccountMapping;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanProduct extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'min_amount',
        'max_amount',
        'min_tenor_months',
        'max_tenor_months',
        'interest_rate',
        'late_fee_daily_rate',
        'grace_period_days',
        'is_active',
    ];

    protected $casts = [
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'late_fee_daily_rate' => 'decimal:4',
        'grace_period_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function glMappings(): HasMany
    {
        return $this->hasMany(GlAccountMapping::class);
    }
}
