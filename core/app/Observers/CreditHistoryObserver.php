<?php

namespace App\Observers;

use App\Modules\Cis\Models\CreditHistory;
use App\Services\AuditLogger;

class CreditHistoryObserver
{
    public function created(CreditHistory $creditHistory): void
    {
        $this->log('created', $creditHistory);
    }

    public function updated(CreditHistory $creditHistory): void
    {
        $this->log('updated', $creditHistory, [
            'changes' => array_keys($creditHistory->getChanges()),
        ]);
    }

    public function deleted(CreditHistory $creditHistory): void
    {
        $this->log('deleted', $creditHistory);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function log(string $action, CreditHistory $creditHistory, array $meta = []): void
    {
        app(AuditLogger::class)->log(
            'credit_history.'.$action,
            CreditHistory::class,
            $creditHistory->id,
            array_merge([
                'customer_id' => $creditHistory->customer_id,
                'institution' => $creditHistory->institution,
                'status' => $creditHistory->status,
            ], $meta),
        );
    }
}
