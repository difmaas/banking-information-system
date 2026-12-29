<?php

namespace App\Modules\Gls\Services;

use App\Modules\Gls\Models\ChartOfAccount;
use App\Modules\Gls\Models\GlAccountMapping;
use App\Modules\Gls\Models\Journal;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\LoanPenalty;
use App\Modules\Lns\Models\LoanProduct;
use App\Modules\Lns\Models\LoanWriteOff;
use App\Modules\Lns\Models\Payment;
use App\Modules\Lns\Models\PaymentReversal;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GlsService
{
    /**
     * @var array<string, array<string, string>>
     */
    private const DEFAULT_MAPPINGS = [
        'disbursement' => [
            'receivable' => '1300',
            'cash' => '1000',
        ],
        'payment' => [
            'cash' => '1000',
            'receivable' => '1300',
            'interest_income' => '4000',
            'interest_receivable' => '1350',
            'penalty_receivable' => '1360',
            'advance' => '2000',
        ],
        'interest_accrual' => [
            'interest_receivable' => '1350',
            'interest_income' => '4000',
        ],
        'penalty_accrual' => [
            'penalty_receivable' => '1360',
            'penalty_income' => '4100',
        ],
        'write_off' => [
            'expense' => '5000',
            'receivable' => '1300',
            'interest_receivable' => '1350',
            'penalty_receivable' => '1360',
        ],
        'reversal' => [
            'cash' => '1000',
            'receivable' => '1300',
            'interest_income' => '4000',
            'interest_receivable' => '1350',
            'penalty_receivable' => '1360',
            'advance' => '2000',
        ],
        'provision' => [
            'expense' => '5100',
            'allowance' => '1400',
        ],
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    public function accountCode(string $event, string $role, ?LoanProduct $product = null): string
    {
        if ($product !== null) {
            $code = GlAccountMapping::query()
                ->where('loan_product_id', $product->id)
                ->where('event', $event)
                ->where('role', $role)
                ->value('account_code');

            if (is_string($code) && $code !== '') {
                return $code;
            }
        }

        $code = self::DEFAULT_MAPPINGS[$event][$role] ?? null;

        if ($code === null) {
            throw new RuntimeException("Pemetaan akun GL tidak ditemukan untuk {$event}.{$role}.");
        }

        return $code;
    }

    /**
     * @param  array<int, array{account_code: string, debit: float|int|string, credit: float|int|string}>  $lines
     */
    public function postJournal(
        string $reference,
        string $description,
        string $sourceType,
        int $sourceId,
        array $lines,
        ?string $date = null,
    ): Journal {
        $lines = array_values(array_filter(
            $lines,
            fn (array $line): bool => round((float) $line['debit'] * 100) !== 0
                || round((float) $line['credit'] * 100) !== 0,
        ));

        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($lines as $line) {
            $totalDebit += (float) $line['debit'];
            $totalCredit += (float) $line['credit'];
        }

        if ((int) round($totalDebit * 100) !== (int) round($totalCredit * 100)) {
            throw new RuntimeException('Journal is not balanced.');
        }

        $journal = DB::transaction(function () use ($reference, $description, $sourceType, $sourceId, $lines, $date): Journal {
            $journal = Journal::query()->create([
                'date' => $date ?? now()->toDateString(),
                'reference' => $reference,
                'description' => $description,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ]);

            foreach ($lines as $line) {
                $account = ChartOfAccount::query()->where('code', $line['account_code'])->firstOrFail();
                $journal->lines()->create([
                    'account_id' => $account->id,
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                ]);
            }

            return $journal;
        });

        $this->audit->log('gls.journal_posted', Journal::class, $journal->id, [
            'reference' => $reference,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
        ]);

        return $journal;
    }

    public function recordDisbursement(Loan $loan): void
    {
        $product = $loan->product;

        $this->postJournal(
            'DISB-'.$loan->id,
            'Pencairan kredit '.$product->name,
            Loan::class,
            $loan->id,
            [
                ['account_code' => $this->accountCode('disbursement', 'receivable', $product), 'debit' => $loan->amount, 'credit' => 0],
                ['account_code' => $this->accountCode('disbursement', 'cash', $product), 'debit' => 0, 'credit' => $loan->amount],
            ],
            $loan->disbursed_at?->toDateString(),
        );
    }

    public function recordPayment(Loan $loan, Payment $payment): void
    {
        $product = $loan->product;
        $principal = round((float) $payment->principal_amount, 2);
        $interest = round((float) $payment->interest_amount, 2);
        $interestReceivable = min($interest, round((float) $payment->interest_receivable_amount, 2));
        $interestIncome = round($interest - $interestReceivable, 2);
        $penalty = round((float) $payment->penalty_amount, 2);
        $advance = round((float) $payment->advance_amount, 2);

        $this->postJournal(
            'PAY-'.$payment->id,
            ($payment->type === 'payoff' ? 'Pelunasan kredit ' : 'Pembayaran angsuran kredit ').$loan->id,
            Payment::class,
            $payment->id,
            [
                ['account_code' => $this->accountCode('payment', 'cash', $product), 'debit' => $payment->amount, 'credit' => 0],
                ['account_code' => $this->accountCode('payment', 'receivable', $product), 'debit' => 0, 'credit' => $principal],
                ['account_code' => $this->accountCode('payment', 'interest_receivable', $product), 'debit' => 0, 'credit' => $interestReceivable],
                ['account_code' => $this->accountCode('payment', 'interest_income', $product), 'debit' => 0, 'credit' => $interestIncome],
                ['account_code' => $this->accountCode('payment', 'penalty_receivable', $product), 'debit' => 0, 'credit' => $penalty],
                ['account_code' => $this->accountCode('payment', 'advance', $product), 'debit' => 0, 'credit' => $advance],
            ],
            $payment->paid_at->toDateString(),
        );
    }

    public function recordInterestAccrual(Loan $loan, float $amount, string $date, string $reference): Journal
    {
        $product = $loan->product;

        return $this->postJournal(
            $reference,
            'Akrual bunga kredit '.$loan->id,
            Loan::class,
            $loan->id,
            [
                ['account_code' => $this->accountCode('interest_accrual', 'interest_receivable', $product), 'debit' => $amount, 'credit' => 0],
                ['account_code' => $this->accountCode('interest_accrual', 'interest_income', $product), 'debit' => 0, 'credit' => $amount],
            ],
            $date,
        );
    }

    public function recordPenaltyAccrual(Loan $loan, LoanPenalty $penalty): void
    {
        $product = $loan->product;

        $this->postJournal(
            'PEN-'.$penalty->id,
            'Denda keterlambatan angsuran kredit '.$loan->id,
            LoanPenalty::class,
            $penalty->id,
            [
                ['account_code' => $this->accountCode('penalty_accrual', 'penalty_receivable', $product), 'debit' => $penalty->amount, 'credit' => 0],
                ['account_code' => $this->accountCode('penalty_accrual', 'penalty_income', $product), 'debit' => 0, 'credit' => $penalty->amount],
            ],
            $penalty->date->toDateString(),
        );
    }

    public function recordWriteOff(Loan $loan, LoanWriteOff $writeOff): void
    {
        $product = $loan->product;

        $this->postJournal(
            'WO-'.$writeOff->id,
            'Penghapusan piutang kredit '.$loan->id,
            LoanWriteOff::class,
            $writeOff->id,
            [
                ['account_code' => $this->accountCode('write_off', 'expense', $product), 'debit' => $writeOff->amount, 'credit' => 0],
                ['account_code' => $this->accountCode('write_off', 'receivable', $product), 'debit' => 0, 'credit' => $writeOff->principal_amount],
                ['account_code' => $this->accountCode('write_off', 'interest_receivable', $product), 'debit' => 0, 'credit' => $writeOff->interest_amount],
                ['account_code' => $this->accountCode('write_off', 'penalty_receivable', $product), 'debit' => 0, 'credit' => $writeOff->penalty_amount],
            ],
            $writeOff->written_off_at->toDateString(),
        );
    }

    public function recordProvision(Loan $loan, float $change, string $reference, string $date): Journal
    {
        $product = $loan->product;
        $amount = round(abs($change), 2);
        $expense = $this->accountCode('provision', 'expense', $product);
        $allowance = $this->accountCode('provision', 'allowance', $product);

        $lines = $change >= 0
            ? [
                ['account_code' => $expense, 'debit' => $amount, 'credit' => 0],
                ['account_code' => $allowance, 'debit' => 0, 'credit' => $amount],
            ]
            : [
                ['account_code' => $allowance, 'debit' => $amount, 'credit' => 0],
                ['account_code' => $expense, 'debit' => 0, 'credit' => $amount],
            ];

        return $this->postJournal(
            $reference,
            ($change >= 0 ? 'Penambahan ' : 'Pelepasan ').'penyisihan kerugian kredit '.$loan->id,
            Loan::class,
            $loan->id,
            $lines,
            $date,
        );
    }

    public function recordReversal(Payment $payment, PaymentReversal $reversal): void
    {
        $loan = $payment->loan()->with('product')->firstOrFail();
        $product = $loan->product;
        $principal = round((float) $payment->principal_amount, 2);
        $interest = round((float) $payment->interest_amount, 2);
        $interestReceivable = min($interest, round((float) $payment->interest_receivable_amount, 2));
        $interestIncome = round($interest - $interestReceivable, 2);
        $penalty = round((float) $payment->penalty_amount, 2);
        $advance = round((float) $payment->advance_amount, 2);

        $this->postJournal(
            'REV-'.$payment->id,
            'Pembatalan pembayaran kredit '.$loan->id,
            PaymentReversal::class,
            $reversal->id,
            [
                ['account_code' => $this->accountCode('reversal', 'cash', $product), 'debit' => 0, 'credit' => $payment->amount],
                ['account_code' => $this->accountCode('reversal', 'receivable', $product), 'debit' => $principal, 'credit' => 0],
                ['account_code' => $this->accountCode('reversal', 'interest_receivable', $product), 'debit' => $interestReceivable, 'credit' => 0],
                ['account_code' => $this->accountCode('reversal', 'interest_income', $product), 'debit' => $interestIncome, 'credit' => 0],
                ['account_code' => $this->accountCode('reversal', 'penalty_receivable', $product), 'debit' => $penalty, 'credit' => 0],
                ['account_code' => $this->accountCode('reversal', 'advance', $product), 'debit' => $advance, 'credit' => 0],
            ],
            $reversal->reversed_at->toDateString(),
        );
    }

    /**
     * @return array{module: string, name: string, status: string}
     */
    public function summary(): array
    {
        return [
            'module' => 'GLS',
            'name' => 'General Ledger System',
            'status' => 'active',
        ];
    }
}
