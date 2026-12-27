<?php

namespace App\Modules\Lns\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanAnalysis extends Model
{
    protected $fillable = [
        'loan_id',
        'analyst_id',
        'collectibility_ok',
        'employment_ok',
        'income_ok',
        'credit_history_ok',
        'survey_result',
        'collateral',
        'credit_score',
        'score_grade',
        'scoring_detail',
        'collateral_value',
        'ltv_ratio',
        'collateral_ok',
        'recommendation',
    ];

    protected $casts = [
        'collectibility_ok' => 'boolean',
        'employment_ok' => 'boolean',
        'income_ok' => 'boolean',
        'credit_history_ok' => 'boolean',
        'credit_score' => 'integer',
        'scoring_detail' => 'array',
        'collateral_value' => 'decimal:2',
        'ltv_ratio' => 'decimal:2',
        'collateral_ok' => 'boolean',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function analyst(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function collaterals(): HasMany
    {
        return $this->hasMany(LoanCollateral::class);
    }
}
