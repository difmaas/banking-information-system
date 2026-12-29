<?php

namespace App\Modules\Lns\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Akad extends Model
{
    protected $fillable = [
        'loan_id',
        'recorded_by',
        'signer_name',
        'signed_at',
        'signature_data',
        'note',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
