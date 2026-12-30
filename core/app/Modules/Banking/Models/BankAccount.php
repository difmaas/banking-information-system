<?php

namespace App\Modules\Banking\Models;

use App\Modules\Gls\Models\ChartOfAccount;
use App\Modules\Gls\Models\JournalLine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankAccount extends Model
{
    protected $fillable = [
        'name',
        'bank_name',
        'account_number',
        'gl_account_code',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function transfers(): HasMany
    {
        return $this->hasMany(FundTransfer::class);
    }

    public function availableBalance(): float
    {
        $account = ChartOfAccount::query()->where('code', $this->gl_account_code)->first();

        if ($account === null) {
            return 0.0;
        }

        $debit = (float) JournalLine::query()->where('account_id', $account->id)->sum('debit');
        $credit = (float) JournalLine::query()->where('account_id', $account->id)->sum('credit');

        return round($debit - $credit, 2);
    }
}
