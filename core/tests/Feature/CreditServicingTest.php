<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Cis\Models\Customer;
use App\Modules\Gls\Models\ChartOfAccount;
use App\Modules\Gls\Models\GlAccountMapping;
use App\Modules\Gls\Models\Journal;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\LoanPenalty;
use App\Modules\Lns\Models\Payment;
use App\Modules\Lns\Services\LnsService;
use App\Modules\Lns\Services\LnsServicingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\TestCase;

class CreditServicingTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createActiveLoan(float $amount = 12000000, int $tenor = 6): Loan
    {
        $service = app(LnsService::class);
        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $approver = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();

        $loan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => $amount,
            'tenor_months' => $tenor,
            'purpose' => 'Testing serviced loan',
        ]);

        $service->verify($loan['id'], $officer->id, 'Diteruskan', null);
        $service->analyze($loan['id'], $analyst->id, [
            'survey_result' => 'Survey selesai.',
            'collateral' => 'Deposito',
        ]);
        $service->approve($loan['id'], $approver->id, 'Setuju');
        $service->recordAkad($loan['id'], [
            'signer_name' => 'Nasabah Demo',
            'signed_at' => now()->toDateString(),
        ], $teller->id);
        $service->disburse($loan['id'], $teller->id);

        return Loan::query()->findOrFail($loan['id']);
    }

    private function prepareOverdueLoanWithAccrual(): Loan
    {
        Carbon::setTestNow('2026-02-10 09:00:00');

        $loan = $this->createActiveLoan();
        $installment = $loan->installments()->orderBy('number')->firstOrFail();
        $installment->update(['due_date' => '2026-02-09']);
        $loan->update(['last_accrued_on' => '2026-02-09']);

        app(LnsServicingService::class)->processDaily('2026-02-10');

        return $loan->refresh();
    }

    public function test_daily_process_accrues_interest_penalties_and_updates_collectibility(): void
    {
        $loan = $this->prepareOverdueLoanWithAccrual();

        $this->assertEqualsWithDelta(5000.0, (float) $loan->accrued_interest, 0.01);
        $this->assertEqualsWithDelta(2150.0, (float) $loan->penalty_outstanding, 0.01);
        $this->assertSame(1, $loan->days_past_due);
        $this->assertSame('Dalam Perhatian Khusus', $loan->collectibility);

        $installment = $loan->installments()->orderBy('number')->firstOrFail();
        $this->assertEqualsWithDelta(2150.0, (float) $installment->penalty_outstanding, 0.01);

        $penalty = LoanPenalty::query()->where('loan_id', $loan->id)->firstOrFail();
        $this->assertSame('Outstanding', $penalty->status);
        $this->assertSame(1, $penalty->days_past_due);

        $customer = Customer::query()->where('channel_user_id', 1)->firstOrFail();
        $this->assertSame('Dalam Perhatian Khusus', $customer->collectibility);

        $interestJournal = Journal::query()->where('reference', 'INT-'.$loan->id.'-2026-02-10')->firstOrFail();
        $this->assertEqualsWithDelta((float) $interestJournal->lines()->sum('debit'), (float) $interestJournal->lines()->sum('credit'), 0.01);

        $penaltyJournal = Journal::query()->where('reference', 'PEN-'.$penalty->id)->firstOrFail();
        $this->assertEqualsWithDelta((float) $penaltyJournal->lines()->sum('debit'), (float) $penaltyJournal->lines()->sum('credit'), 0.01);

        $summary = app(LnsServicingService::class)->processDaily('2026-02-10');
        $this->assertEquals(0.0, $summary['interest_accrued']);
        $this->assertSame(0, $summary['penalties_created']);
        $this->assertEqualsWithDelta(5000.0, (float) $loan->refresh()->accrued_interest, 0.01);
        $this->assertSame(1, LoanPenalty::query()->where('loan_id', $loan->id)->count());
    }

    public function test_payment_allocates_penalty_then_interest_then_principal(): void
    {
        $loan = $this->prepareOverdueLoanWithAccrual();
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $installment = $loan->installments()->orderBy('number')->firstOrFail();

        $result = app(LnsService::class)->recordPayment($loan->id, [
            'installment_id' => $installment->id,
            'amount' => 153150,
            'reference' => 'PAY-ALLOC-TEST',
        ], $teller->id);

        $loan->refresh();
        $installment->refresh();

        $this->assertEqualsWithDelta(2150.0, (float) $result['penalty_amount'], 0.01);
        $this->assertEqualsWithDelta(150000.0, (float) $result['interest_amount'], 0.01);
        $this->assertEqualsWithDelta(1000.0, (float) $result['principal_amount'], 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $result['advance_amount'], 0.01);
        $this->assertSame('Sebagian', $installment->status);
        $this->assertEqualsWithDelta(2150.0, (float) $installment->paid_penalty, 0.01);
        $this->assertEqualsWithDelta(150000.0, (float) $installment->paid_interest, 0.01);
        $this->assertEqualsWithDelta(1000.0, (float) $installment->paid_principal, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $installment->penalty_outstanding, 0.01);
        $this->assertEqualsWithDelta(11999000.0, (float) $loan->outstanding, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $loan->accrued_interest, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $loan->penalty_outstanding, 0.01);

        $penalty = LoanPenalty::query()->where('loan_id', $loan->id)->firstOrFail();
        $this->assertSame('Paid', $penalty->status);

        $payment = Payment::query()->findOrFail($result['id']);
        $this->assertEqualsWithDelta(5000.0, (float) $payment->interest_receivable_amount, 0.01);
        $this->assertSame(3, $payment->allocations()->count());

        $journal = Journal::query()->where('reference', 'PAY-'.$payment->id)->with('lines.account')->firstOrFail();
        $byCode = $journal->lines
            ->groupBy(fn ($line): string => (string) $line->account?->code)
            ->map(fn ($lines): array => [
                'debit' => round((float) $lines->sum('debit'), 2),
                'credit' => round((float) $lines->sum('credit'), 2),
            ]);

        $this->assertEqualsWithDelta(153150.0, $byCode['1000']['debit'], 0.01);
        $this->assertEqualsWithDelta(2150.0, $byCode['1360']['credit'], 0.01);
        $this->assertEqualsWithDelta(5000.0, $byCode['1350']['credit'], 0.01);
        $this->assertEqualsWithDelta(145000.0, $byCode['4000']['credit'], 0.01);
        $this->assertEqualsWithDelta(1000.0, $byCode['1300']['credit'], 0.01);
        $this->assertEqualsWithDelta((float) $journal->lines()->sum('debit'), (float) $journal->lines()->sum('credit'), 0.01);
    }

    public function test_reversal_restores_balances_and_posts_reverse_journal(): void
    {
        Carbon::setTestNow('2026-02-10 09:00:00');

        $service = app(LnsService::class);
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $komite = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $loan = $this->createActiveLoan();
        $installment = $loan->installments()->orderBy('number')->firstOrFail();
        $outstandingBefore = (float) $loan->outstanding;

        $result = $service->recordPayment($loan->id, [
            'installment_id' => $installment->id,
            'amount' => (float) $installment->amount,
            'reference' => 'PAY-REV-TEST',
        ], $teller->id);

        $this->assertSame('Lunas', $installment->refresh()->status);

        $reversal = $service->reversePayment($result['id'], 'Salah input nominal', $komite->id);

        $loan->refresh();
        $installment->refresh();

        $this->assertSame($result['id'], $reversal['payment_id']);
        $this->assertEqualsWithDelta((float) $installment->amount, (float) $reversal['amount'], 0.01);
        $this->assertSame('Belum Lunas', $installment->status);
        $this->assertEqualsWithDelta(0.0, (float) $installment->paid_principal, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $installment->paid_interest, 0.01);
        $this->assertEqualsWithDelta($outstandingBefore, (float) $loan->outstanding, 0.01);
        $this->assertSame('Aktif', $loan->status);
        $this->assertTrue(Payment::query()->findOrFail($result['id'])->isReversed());

        $journal = Journal::query()->where('reference', 'REV-'.$result['id'])->firstOrFail();
        $this->assertEqualsWithDelta((float) $journal->lines()->sum('debit'), (float) $journal->lines()->sum('credit'), 0.01);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sudah dibatalkan');
        $service->reversePayment($result['id'], 'Dua kali', $komite->id);
    }

    public function test_payoff_clears_loan_and_waives_remaining_interest(): void
    {
        $loan = $this->prepareOverdueLoanWithAccrual();
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $service = app(LnsService::class);

        $quote = $service->payoffQuote($loan->id);
        $this->assertEqualsWithDelta(12000000.0, (float) $quote['principal'], 0.01);
        $this->assertEqualsWithDelta(5000.0, (float) $quote['accrued_interest'], 0.01);
        $this->assertEqualsWithDelta(2150.0, (float) $quote['penalty'], 0.01);
        $this->assertEqualsWithDelta(12007150.0, (float) $quote['total'], 0.01);

        $result = $service->payoff($loan->id, [
            'amount' => $quote['total'],
            'reference' => 'PAYOFF-TEST',
        ], $teller->id);

        $loan->refresh();

        $this->assertSame('Lunas', $loan->status);
        $this->assertEqualsWithDelta(0.0, (float) $loan->outstanding, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $loan->accrued_interest, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $loan->penalty_outstanding, 0.01);
        $this->assertSame(0, $loan->installments()->whereIn('status', ['Belum Lunas', 'Sebagian'])->count());

        $payment = Payment::query()->findOrFail($result['id']);
        $this->assertSame('payoff', $payment->type);
        $this->assertEqualsWithDelta(12000000.0, (float) $payment->principal_amount, 0.01);
        $this->assertEqualsWithDelta(5000.0, (float) $payment->interest_amount, 0.01);
        $this->assertEqualsWithDelta(2150.0, (float) $payment->penalty_amount, 0.01);

        $journal = Journal::query()->where('reference', 'PAY-'.$payment->id)->firstOrFail();
        $this->assertEqualsWithDelta((float) $journal->lines()->sum('debit'), (float) $journal->lines()->sum('credit'), 0.01);
    }

    public function test_restructure_cancels_unpaid_installments_and_creates_new_schedule(): void
    {
        Carbon::setTestNow('2026-02-10 09:00:00');

        $service = app(LnsService::class);
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $komite = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $loan = $this->createActiveLoan();
        $firstInstallment = $loan->installments()->orderBy('number')->firstOrFail();

        $service->recordPayment($loan->id, [
            'installment_id' => $firstInstallment->id,
            'amount' => (float) $firstInstallment->amount,
            'reference' => 'PAY-BEFORE-RESTRUCTURE',
        ], $teller->id);

        $loan->refresh();
        $outstandingBefore = (float) $loan->outstanding;

        $result = $service->restructure($loan->id, [
            'type' => 'Reschedule',
            'new_tenor_months' => 4,
            'new_interest_rate' => 1,
            'reason' => 'Nasabah kesulitan bayar',
        ], $komite->id);

        $loan->refresh();
        $installments = $loan->installments()->orderBy('number')->get();

        $this->assertSame(1, $loan->restructures()->count());
        $this->assertEqualsWithDelta(1.0, (float) $loan->interest_rate, 0.01);
        $this->assertSame(5, (int) $loan->tenor_months);
        $this->assertSame(10, $installments->count());
        $this->assertSame(5, $installments->where('status', 'Dibatalkan')->count());
        $this->assertSame(1, $installments->where('status', 'Lunas')->count());
        $this->assertSame(4, $installments->where('status', 'Belum Lunas')->count());

        $newInstallments = $installments->where('number', '>', 6)->values();
        $this->assertEqualsWithDelta($outstandingBefore, round($newInstallments->sum('principal'), 2), 1.0);
        $this->assertEqualsWithDelta(100000.0, (float) $newInstallments->first()->interest, 0.01);
        $this->assertEqualsWithDelta((float) $loan->outstanding, (float) $outstandingBefore, 0.01);
        $this->assertSame(4, $newInstallments->where('status', 'Belum Lunas')->count());
    }

    public function test_write_off_clears_loan_and_posts_write_off_journal(): void
    {
        $loan = $this->prepareOverdueLoanWithAccrual();
        $komite = User::query()->where('email', 'komite@bis.test')->firstOrFail();

        $result = app(LnsService::class)->writeOff($loan->id, 'Piutang tidak tertagih', $komite->id);

        $loan->refresh();

        $this->assertSame('Dihapuskan', $loan->status);
        $this->assertEqualsWithDelta(0.0, (float) $loan->outstanding, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $loan->accrued_interest, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $loan->penalty_outstanding, 0.01);
        $this->assertNotNull($loan->written_off_at);
        $this->assertEqualsWithDelta(12007150.0, (float) $result['amount'], 0.01);
        $this->assertSame(0, $loan->installments()->whereIn('status', ['Belum Lunas', 'Sebagian'])->count());
        $this->assertSame(0, LoanPenalty::query()->where('loan_id', $loan->id)->where('status', 'Outstanding')->count());

        $journal = Journal::query()->where('reference', 'WO-'.$result['id'])->with('lines.account')->firstOrFail();
        $byCode = $journal->lines
            ->groupBy(fn ($line): string => (string) $line->account?->code)
            ->map(fn ($lines): array => [
                'debit' => round((float) $lines->sum('debit'), 2),
                'credit' => round((float) $lines->sum('credit'), 2),
            ]);

        $this->assertEqualsWithDelta(12007150.0, $byCode['5000']['debit'], 0.01);
        $this->assertEqualsWithDelta(12000000.0, $byCode['1300']['credit'], 0.01);
        $this->assertEqualsWithDelta(5000.0, $byCode['1350']['credit'], 0.01);
        $this->assertEqualsWithDelta(2150.0, $byCode['1360']['credit'], 0.01);
        $this->assertEqualsWithDelta((float) $journal->lines()->sum('debit'), (float) $journal->lines()->sum('credit'), 0.01);
    }

    public function test_gl_mapping_override_is_used_for_journal_lines(): void
    {
        Carbon::setTestNow('2026-02-10 09:00:00');

        ChartOfAccount::query()->create([
            'code' => '1010',
            'name' => 'Kas Cabang',
            'type' => 'Asset',
            'normal_balance' => 'Debit',
        ]);

        GlAccountMapping::query()->updateOrCreate(
            ['loan_product_id' => 1, 'event' => 'payment', 'role' => 'cash'],
            ['account_code' => '1010'],
        );

        $loan = $this->createActiveLoan();
        $installment = $loan->installments()->orderBy('number')->firstOrFail();
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();

        $result = app(LnsService::class)->recordPayment($loan->id, [
            'installment_id' => $installment->id,
            'amount' => (float) $installment->amount,
            'reference' => 'PAY-MAP-TEST',
        ], $teller->id);

        $journal = Journal::query()->where('reference', 'PAY-'.$result['id'])->with('lines.account')->firstOrFail();
        $cashLine = $journal->lines->first(fn ($line): bool => (string) $line->account?->code === '1010');

        $this->assertNotNull($cashLine);
        $this->assertEqualsWithDelta((float) $installment->amount, (float) $cashLine->debit, 0.01);
    }

    public function test_daily_command_processes_loans(): void
    {
        Carbon::setTestNow('2026-02-10 09:00:00');

        $loan = $this->createActiveLoan();
        $installment = $loan->installments()->orderBy('number')->firstOrFail();
        $installment->update(['due_date' => '2026-02-09']);
        $loan->update(['last_accrued_on' => '2026-02-09']);

        $this->artisan('lns:accrue-daily', ['--date' => '2026-02-10'])
            ->assertSuccessful();

        $loan->refresh();
        $this->assertEqualsWithDelta(5000.0, (float) $loan->accrued_interest, 0.01);
        $this->assertEqualsWithDelta(2150.0, (float) $loan->penalty_outstanding, 0.01);
    }
}
