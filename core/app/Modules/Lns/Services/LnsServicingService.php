<?php

namespace App\Modules\Lns\Services;

use App\Models\SystemParameter;
use App\Modules\Cis\Models\Customer;
use App\Modules\Gls\Models\Journal;
use App\Modules\Gls\Services\GlsService;
use App\Modules\Lns\Models\Installment;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\LoanNotification;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LnsServicingService
{
    public function __construct(
        private readonly GlsService $gls,
        private readonly LnsProvisionService $provisions,
    ) {}

    /**
     * Run daily interest accrual, penalty generation, delinquency updates, and PPKA.
     *
     * @return array{date: string, loans_processed: int, interest_accrued: float, penalties_created: int, penalties_amount: float, notifications_created: int, provision_change: float}
     */
    public function processDaily(CarbonInterface|string|null $date = null): array
    {
        $asOf = ($date === null ? now() : Carbon::parse($date))->startOfDay();

        $summary = [
            'date' => $asOf->toDateString(),
            'loans_processed' => 0,
            'interest_accrued' => 0.0,
            'penalties_created' => 0,
            'penalties_amount' => 0.0,
            'notifications_created' => 0,
            'provision_change' => 0.0,
        ];

        Loan::query()
            ->where('status', 'Aktif')
            ->orderBy('id')
            ->pluck('id')
            ->each(function (int $loanId) use ($asOf, &$summary): void {
                $result = DB::transaction(function () use ($loanId, $asOf): array {
                    $loan = Loan::query()
                        ->with(['product', 'customer'])
                        ->whereKey($loanId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($loan->status !== 'Aktif') {
                        return ['interest' => 0.0, 'penalties_count' => 0, 'penalties_amount' => 0.0, 'notifications_count' => 0, 'provision_change' => 0.0];
                    }

                    $this->updateDelinquency($loan, $asOf);
                    $interest = $this->accrueInterest($loan, $asOf);
                    [$penaltiesCount, $penaltiesAmount] = $this->accruePenalties($loan, $asOf);
                    $provisionChange = $this->provisions->sync($loan, $asOf)['change'];
                    $notificationsCount = $this->notifyDueInstallments($loan, $asOf);

                    return [
                        'interest' => $interest,
                        'penalties_count' => $penaltiesCount,
                        'penalties_amount' => $penaltiesAmount,
                        'notifications_count' => $notificationsCount,
                        'provision_change' => $provisionChange,
                    ];
                });

                $summary['loans_processed']++;
                $summary['interest_accrued'] = round($summary['interest_accrued'] + $result['interest'], 2);
                $summary['penalties_created'] += $result['penalties_count'];
                $summary['penalties_amount'] = round($summary['penalties_amount'] + $result['penalties_amount'], 2);
                $summary['notifications_created'] += $result['notifications_count'];
                $summary['provision_change'] = round($summary['provision_change'] + $result['provision_change'], 2);
            });

        return $summary;
    }

    public function dailyInterestAmount(Loan $loan): float
    {
        return round((float) $loan->amount * (float) $loan->interest_rate / 100 / 30, 2);
    }

    public function collectibilityForDpd(int $daysPastDue): string
    {
        if ($daysPastDue <= 0) {
            return 'Lancar';
        }

        $special = (int) SystemParameter::value('collectibility_dpd_special', 1);
        $substandard = (int) SystemParameter::value('collectibility_dpd_substandard', 91);
        $doubtful = (int) SystemParameter::value('collectibility_dpd_doubtful', 121);
        $loss = (int) SystemParameter::value('collectibility_dpd_loss', 181);

        return match (true) {
            $daysPastDue < $special => 'Lancar',
            $daysPastDue < $substandard => 'Dalam Perhatian Khusus',
            $daysPastDue < $doubtful => 'Kurang Lancar',
            $daysPastDue < $loss => 'Diragukan',
            default => 'Macet',
        };
    }

    private function accrueInterest(Loan $loan, Carbon $asOf): float
    {
        $lastAccrued = $loan->last_accrued_on?->copy()->startOfDay()
            ?? $loan->disbursed_at?->copy()->startOfDay()
            ?? $asOf->copy()->subDay();

        if ($asOf->lessThanOrEqualTo($lastAccrued)) {
            return 0.0;
        }

        if (in_array((string) $loan->collectibility, ['Kurang Lancar', 'Diragukan', 'Macet'], true)) {
            $loan->update(['last_accrued_on' => $asOf->toDateString()]);

            return 0.0;
        }

        $days = (int) $lastAccrued->diffInDays($asOf);
        $daily = $this->dailyInterestAmount($loan);

        if ($daily <= 0) {
            $loan->update(['last_accrued_on' => $asOf->toDateString()]);

            return 0.0;
        }

        $amount = round($daily * $days, 2);
        $reference = 'INT-'.$loan->id.'-'.$asOf->toDateString();

        if (Journal::query()->where('reference', $reference)->exists()) {
            $loan->update(['last_accrued_on' => $asOf->toDateString()]);

            return 0.0;
        }

        $this->gls->recordInterestAccrual($loan, $amount, $asOf->toDateString(), $reference);

        $loan->update([
            'accrued_interest' => round((float) $loan->accrued_interest + $amount, 2),
            'last_accrued_on' => $asOf->toDateString(),
        ]);

        return $amount;
    }

    /**
     * @return array{0: int, 1: float}
     */
    private function accruePenalties(Loan $loan, Carbon $asOf): array
    {
        $rate = (float) $loan->product->late_fee_daily_rate;
        $graceDays = (int) $loan->product->grace_period_days;

        if ($rate <= 0) {
            return [0, 0.0];
        }

        $created = 0;
        $total = 0.0;

        $installments = $loan->installments()
            ->whereIn('status', ['Belum Lunas', 'Sebagian'])
            ->orderBy('number')
            ->get();

        foreach ($installments as $installment) {
            /** @var Installment $installment */
            $dueDate = $installment->due_date->copy()->startOfDay();

            if ($asOf->lessThanOrEqualTo($dueDate)) {
                continue;
            }

            $daysPastDue = (int) $dueDate->diffInDays($asOf);

            if ($daysPastDue <= $graceDays) {
                continue;
            }

            $base = $installment->remainingAmount();

            if ($base <= 0.001) {
                continue;
            }

            $amount = round($base * $rate / 100, 2);

            if ($amount <= 0.001) {
                continue;
            }

            if ($installment->penalties()->whereDate('date', $asOf->toDateString())->exists()) {
                continue;
            }

            $penalty = $installment->penalties()->create([
                'loan_id' => $loan->id,
                'date' => $asOf->toDateString(),
                'days_past_due' => $daysPastDue,
                'amount' => $amount,
                'paid_amount' => 0,
                'status' => 'Outstanding',
            ]);

            $installment->increment('penalty_outstanding', $amount);
            $loan->update([
                'penalty_outstanding' => round((float) $loan->penalty_outstanding + $amount, 2),
            ]);

            $this->gls->recordPenaltyAccrual($loan, $penalty);

            $created++;
            $total = round($total + $amount, 2);
        }

        return [$created, $total];
    }

    public function refreshDelinquency(Loan $loan, CarbonInterface|string|null $asOf = null): void
    {
        $date = ($asOf === null ? now() : Carbon::parse($asOf))->startOfDay();

        $this->updateDelinquency($loan, $date);
    }

    private function updateDelinquency(Loan $loan, Carbon $asOf): void
    {
        $installments = $loan->installments()
            ->whereIn('status', ['Belum Lunas', 'Sebagian'])
            ->get();

        $maxDpd = 0;

        foreach ($installments as $installment) {
            $dueDate = $installment->due_date->copy()->startOfDay();

            if ($asOf->greaterThan($dueDate)) {
                $maxDpd = max($maxDpd, (int) $dueDate->diffInDays($asOf));
            }
        }

        $collectibility = $this->collectibilityForDpd($maxDpd);
        $loan->update([
            'days_past_due' => $maxDpd,
            'collectibility' => $collectibility,
        ]);

        $this->syncCustomerCollectibility($loan->customer);
    }

    private function notifyDueInstallments(Loan $loan, Carbon $asOf): int
    {
        $reminderDays = max(0, (int) SystemParameter::value('reminder_days_before_due', 3));
        $until = $asOf->copy()->addDays($reminderDays);
        $created = 0;

        $installments = $loan->installments()
            ->whereIn('status', ['Belum Lunas', 'Sebagian'])
            ->whereDate('due_date', '>=', $asOf->toDateString())
            ->whereDate('due_date', '<=', $until->toDateString())
            ->orderBy('due_date')
            ->get();

        foreach ($installments as $installment) {
            /** @var Installment $installment */
            $dueDate = $installment->due_date->toDateString();
            $title = 'Pengingat Angsuran #'.$installment->number.' - '.$dueDate;
            $message = 'Angsuran ke-'.$installment->number
                .' sebesar Rp '.number_format($installment->remainingAmount(), 0, ',', '.')
                .' jatuh tempo pada '.$dueDate.'.';

            $notification = LoanNotification::query()->firstOrCreate(
                [
                    'loan_id' => $loan->id,
                    'status' => 'Jatuh Tempo',
                    'title' => $title,
                ],
                [
                    'customer_id' => $loan->customer_id,
                    'message' => $message,
                ],
            );

            if ($notification->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }

    private function syncCustomerCollectibility(?Customer $customer): void
    {
        if ($customer === null) {
            return;
        }

        $ranks = [
            'Lancar' => 0,
            'Dalam Perhatian Khusus' => 1,
            'Kurang Lancar' => 2,
            'Diragukan' => 3,
            'Macet' => 4,
        ];

        $worst = 'Lancar';
        $worstRank = 0;

        foreach ($customer->loans()->where('status', 'Aktif')->pluck('collectibility') as $collectibility) {
            $rank = $ranks[(string) $collectibility] ?? 0;

            if ($rank > $worstRank) {
                $worstRank = $rank;
                $worst = (string) $collectibility;
            }
        }

        if ($customer->collectibility !== $worst) {
            $customer->update(['collectibility' => $worst]);
        }
    }
}
