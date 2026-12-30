<?php

namespace App\Modules\Banking\Models;

use App\Models\User;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\Payment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundTransfer extends Model
{
    protected $fillable = [
        'reference',
        'type',
        'direction',
        'bank_account_id',
        'customer_account_id',
        'loan_id',
        'payment_id',
        'amount',
        'bank_balance_after',
        'customer_balance_after',
        'description',
        'transferred_at',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'bank_balance_after' => 'decimal:2',
        'customer_balance_after' => 'decimal:2',
        'transferred_at' => 'datetime',
    ];

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'disbursement' => 'Pencairan Kredit',
            'payment' => 'Pembayaran Angsuran',
            'reversal' => 'Pembalikan Pembayaran',
            'topup' => 'Top Up Saldo',
            default => ucfirst($this->type),
        };
    }
}
