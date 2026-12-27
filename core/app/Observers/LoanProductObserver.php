<?php

namespace App\Observers;

use App\Modules\Lns\Models\LoanProduct;
use App\Services\AuditLogger;

class LoanProductObserver
{
    public function created(LoanProduct $product): void
    {
        $this->log('created', $product);
    }

    public function updated(LoanProduct $product): void
    {
        $this->log('updated', $product, [
            'changes' => array_keys($product->getChanges()),
        ]);
    }

    public function deleted(LoanProduct $product): void
    {
        $this->log('deleted', $product);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function log(string $action, LoanProduct $product, array $meta = []): void
    {
        app(AuditLogger::class)->log(
            'loan_product.'.$action,
            LoanProduct::class,
            $product->id,
            array_merge(['code' => $product->code], $meta),
        );
    }
}
