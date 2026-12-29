<?php

namespace App\Modules\Lns\Services;

use App\Models\SystemParameter;
use App\Modules\Gls\Models\Journal;
use App\Modules\Gls\Services\GlsService;
use App\Modules\Lns\Models\Loan;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class LnsProvisionService
{
    public function __construct(private readonly GlsService $gls) {}

    public function rateFor(string $collectibility): float
    {
        $key = match ($collectibility) {
            'Lancar' => 'ppka_rate_lancar',
            'Dalam Perhatian Khusus' => 'ppka_rate_dpk',
            'Kurang Lancar' => 'ppka_rate_kurang_lancar',
            'Diragukan' => 'ppka_rate_diragukan',
            default => 'ppka_rate_macet',
        };
        $default = match ($key) {
            'ppka_rate_lancar' => 1,
            'ppka_rate_dpk' => 5,
            'ppka_rate_kurang_lancar' => 15,
            'ppka_rate_diragukan' => 50,
            default => 100,
        };

        return max(0.0, min(100.0, (float) SystemParameter::value($key, $default)));
    }

    public function exposureBase(Loan $loan): float
    {
        return round(
            max(0, (float) $loan->outstanding) + max(0, (float) $loan->accrued_interest),
            2,
        );
    }

    public function targetAmount(Loan $loan): float
    {
        return round(
            $this->exposureBase($loan) * $this->rateFor((string) $loan->collectibility) / 100,
            2,
        );
    }

    /**
     * @return array{change: float, provision: float, rate: float}
     */
    public function sync(Loan $loan, CarbonInterface|string $asOf): array
    {
        $date = Carbon::parse($asOf)->toDateString();
        $rate = $this->rateFor((string) $loan->collectibility);
        $target = $this->targetAmount($loan);
        $current = round((float) $loan->provision_amount, 2);
        $change = round($target - $current, 2);

        if (abs($change) >= 0.01) {
            $reference = $this->nextReference('PPKA', (int) $loan->id, $date);
            $this->gls->recordProvision($loan, $change, $reference, $date);
        }

        $loan->update([
            'provision_rate' => $rate,
            'provision_amount' => $target,
            'provision_updated_on' => $date,
        ]);

        return [
            'change' => $change,
            'provision' => $target,
            'rate' => $rate,
        ];
    }

    /**
     * @return array{released: float}
     */
    public function release(Loan $loan, CarbonInterface|string $asOf, string $tag): array
    {
        $current = round((float) $loan->provision_amount, 2);

        if ($current <= 0.001) {
            return ['released' => 0.0];
        }

        $date = Carbon::parse($asOf)->toDateString();
        $reference = $this->nextReference('PPKA-REL-'.$tag, (int) $loan->id, $date);
        $this->gls->recordProvision($loan, -$current, $reference, $date);

        $loan->update([
            'provision_rate' => 0,
            'provision_amount' => 0,
            'provision_updated_on' => $date,
        ]);

        return ['released' => $current];
    }

    private function nextReference(string $prefix, int $loanId, string $date): string
    {
        $base = $prefix.'-'.$loanId.'-'.$date;
        $reference = $base;
        $sequence = 2;

        while (Journal::query()->where('reference', $reference)->exists()) {
            $reference = $base.'-'.$sequence;
            $sequence++;
        }

        return $reference;
    }
}
