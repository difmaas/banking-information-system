<?php

namespace App\Modules\Gls\Models;

use App\Modules\Lns\Models\LoanProduct;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GlAccountMapping extends Model
{
    protected $fillable = [
        'loan_product_id',
        'event',
        'role',
        'account_code',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(LoanProduct::class, 'loan_product_id');
    }
}
