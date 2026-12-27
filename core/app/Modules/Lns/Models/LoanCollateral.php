<?php

namespace App\Modules\Lns\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanCollateral extends Model
{
    protected $fillable = [
        'loan_id',
        'loan_analysis_id',
        'type',
        'description',
        'owner_name',
        'document_number',
        'market_value',
        'appraisal_value',
        'appraised_by',
        'appraised_at',
        'notes',
    ];

    protected $casts = [
        'market_value' => 'decimal:2',
        'appraisal_value' => 'decimal:2',
        'appraised_at' => 'datetime',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(LoanAnalysis::class, 'loan_analysis_id');
    }
}
