<?php

namespace App\Modules\Banking\Models;

use App\Modules\Cis\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAccount extends Model
{
    protected $fillable = [
        'customer_id',
        'bank_name',
        'account_number',
        'account_holder_name',
        'balance',
        'is_active',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(FundTransfer::class);
    }
}
