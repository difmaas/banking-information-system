<?php

namespace App\Modules\Cis\Models;

use App\Modules\Banking\Models\CustomerAccount;
use App\Modules\Banking\Models\FundTransfer;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\LoanNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    protected $fillable = [
        'channel_user_id',
        'nik',
        'name',
        'email',
        'phone',
        'address',
        'occupation',
        'work_duration',
        'monthly_income',
        'monthly_expense',
        'collectibility',
        'kyc_identity_ok',
        'kyc_address_ok',
        'kyc_documents_ok',
        'kyc_pep',
        'kyc_sanctions',
        'kyc_risk_level',
        'kyc_status',
        'kyc_notes',
        'kyc_verified_at',
        'kyc_verified_by',
        'aml_checked_at',
        'aml_checked_by',
        'aml_notes',
    ];

    protected $casts = [
        'work_duration' => 'integer',
        'monthly_income' => 'decimal:2',
        'monthly_expense' => 'decimal:2',
        'kyc_identity_ok' => 'boolean',
        'kyc_address_ok' => 'boolean',
        'kyc_documents_ok' => 'boolean',
        'kyc_pep' => 'boolean',
        'kyc_sanctions' => 'boolean',
        'kyc_verified_at' => 'datetime',
        'aml_checked_at' => 'datetime',
    ];

    public function documents(): HasMany
    {
        return $this->hasMany(CustomerDocument::class);
    }

    public function creditHistories(): HasMany
    {
        return $this->hasMany(CreditHistory::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(LoanNotification::class);
    }

    public function account(): HasOne
    {
        return $this->hasOne(CustomerAccount::class);
    }

    public function accountTransfers(): HasManyThrough
    {
        return $this->hasManyThrough(FundTransfer::class, CustomerAccount::class, 'customer_id', 'customer_account_id');
    }
}
