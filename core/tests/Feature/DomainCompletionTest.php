<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\SystemParameter;
use App\Models\User;
use App\Modules\Banking\Services\BankingService;
use App\Modules\Cis\Models\Customer;
use App\Modules\Cis\Services\CisService;
use App\Modules\Gls\Models\Journal;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Services\LnsService;
use Database\Seeders\DomainSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DomainCompletionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_domain_seeder_repairs_incomplete_demo_customer_kyc(): void
    {
        $customer = Customer::query()->where('channel_user_id', 1)->firstOrFail();
        $customer->forceFill([
            'kyc_identity_ok' => false,
            'kyc_address_ok' => false,
            'kyc_documents_ok' => false,
            'kyc_status' => 'Belum Verifikasi',
            'kyc_verified_at' => null,
            'aml_checked_at' => null,
        ])->save();

        $this->seed(DomainSeeder::class);

        $customer->refresh();

        $this->assertTrue($customer->kyc_identity_ok);
        $this->assertTrue($customer->kyc_address_ok);
        $this->assertTrue($customer->kyc_documents_ok);
        $this->assertSame('Terverifikasi', $customer->kyc_status);
        $this->assertNotNull($customer->aml_checked_at);
    }

    public function test_customer_profile_update_is_audited(): void
    {
        $customer = Customer::query()->where('channel_user_id', 1)->firstOrFail();

        app(CisService::class)->updateProfile(1, [
            'phone' => '081298765432',
            'occupation' => 'Analis Statistik',
            'monthly_income' => 9000000,
            'address' => 'Jl. Audit No. 1',
        ]);

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'customer.updated')
                ->where('subject_id', $customer->id)
                ->exists(),
        );
    }

    public function test_disbursement_requires_akad(): void
    {
        $service = app(LnsService::class);
        $loan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 10000000,
            'tenor_months' => 6,
        ]);

        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $approver = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();

        $service->verify($loan['id'], $officer->id, 'Diteruskan', null);
        $service->analyze($loan['id'], $analyst->id, [
            'survey_result' => 'Survey lapangan selesai.',
            'collateral' => 'Deposito',
        ]);
        $service->approve($loan['id'], $approver->id, 'Setuju');

        try {
            $service->disburse($loan['id'], $teller->id);
            $this->fail('Disbursement should fail without akad.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Akad belum dicatat', $exception->getMessage());
        }
    }

    public function test_partial_payment_is_allocated_and_marks_installment_partially_paid(): void
    {
        $service = app(LnsService::class);
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $loan = Loan::query()->where('status', 'Aktif')->firstOrFail();
        $installment = $loan->installments()
            ->where('status', 'Belum Lunas')
            ->orderBy('number')
            ->firstOrFail();
        $outstandingBefore = (float) $loan->outstanding;

        $result = $service->recordPayment($loan->id, [
            'installment_id' => $installment->id,
            'amount' => (float) $installment->interest + 100000,
            'reference' => 'PAY-PARTIAL-TEST',
        ], $teller->id);

        $installment->refresh();
        $loan->refresh();

        $this->assertSame('Sebagian', $installment->status);
        $this->assertEqualsWithDelta((float) $installment->interest, (float) $installment->paid_interest, 0.01);
        $this->assertEqualsWithDelta(100000.0, (float) $installment->paid_principal, 0.01);
        $this->assertEqualsWithDelta($outstandingBefore - 100000, (float) $loan->outstanding, 0.01);
        $this->assertEqualsWithDelta(100000.0, (float) $result['principal_amount'], 0.01);

        $journal = Journal::query()->where('reference', 'PAY-'.$result['id'])->firstOrFail();
        $this->assertEqualsWithDelta((float) $journal->lines()->sum('debit'), (float) $journal->lines()->sum('credit'), 0.01);
    }

    public function test_analyst_cannot_approve_own_analysis(): void
    {
        $service = app(LnsService::class);
        $loan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 6,
        ]);

        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $analyst->givePermissionTo('lns.approve');

        $service->verify($loan['id'], $officer->id, 'Diteruskan', null);
        $service->analyze($loan['id'], $analyst->id, [
            'survey_result' => 'Survey lapangan selesai.',
            'collateral' => 'Deposito',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Analis tidak boleh menjadi pemutus');

        $service->approve($loan['id'], $analyst->id, 'Setuju');
    }

    public function test_tiered_approval_requires_distinct_approvers(): void
    {
        $service = app(LnsService::class);
        $loan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 30000000,
            'tenor_months' => 12,
        ]);

        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $firstApprover = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $secondApprover = User::query()->where('email', 'komite2@bis.test')->firstOrFail();

        $service->verify($loan['id'], $officer->id, 'Diteruskan', null);
        $service->analyze($loan['id'], $analyst->id, [
            'survey_result' => 'Survey lapangan selesai.',
            'collateral' => 'Deposito',
        ]);

        $first = $service->approve($loan['id'], $firstApprover->id, 'Setuju');

        $this->assertSame(2, $first['level']);
        $this->assertSame('Analisis', $first['status']);

        $second = $service->approve($loan['id'], $secondApprover->id, 'Setuju');

        $this->assertSame('Disetujui', $second['status']);
    }

    public function test_duplicate_approver_is_rejected(): void
    {
        $service = app(LnsService::class);
        $loan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 30000000,
            'tenor_months' => 12,
        ]);

        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $approver = User::query()->where('email', 'komite@bis.test')->firstOrFail();

        $service->verify($loan['id'], $officer->id, 'Diteruskan', null);
        $service->analyze($loan['id'], $analyst->id, [
            'survey_result' => 'Survey lapangan selesai.',
            'collateral' => 'Deposito',
        ]);
        $service->approve($loan['id'], $approver->id, 'Setuju');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sudah memberikan keputusan');

        $service->approve($loan['id'], $approver->id, 'Setuju');
    }

    public function test_workflow_transitions_are_enforced(): void
    {
        $service = app(LnsService::class);
        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();

        $activeLoan = Loan::query()->where('status', 'Aktif')->firstOrFail();

        try {
            $service->verify($activeLoan->id, $officer->id, 'Diteruskan', null);
            $this->fail('Verifying an active loan should fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Verifikasi hanya dapat', $exception->getMessage());
        }

        $submittedLoan = Loan::query()->where('status', 'Diajukan')->firstOrFail();

        try {
            $service->analyze($submittedLoan->id, $analyst->id, ['survey_result' => 'Survey.']);
            $this->fail('Analyzing a submitted loan should fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Analisis hanya dapat', $exception->getMessage());
        }
    }

    public function test_rejection_reason_and_survey_are_required(): void
    {
        $service = app(LnsService::class);
        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();

        $rejectedLoan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 6,
        ]);

        try {
            $service->verify($rejectedLoan['id'], $officer->id, 'Tolak', null);
            $this->fail('Rejecting without a reason should fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Alasan wajib', $exception->getMessage());
        }

        $surveyLoan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 6,
        ]);
        $service->verify($surveyLoan['id'], $officer->id, 'Diteruskan', null);

        try {
            $service->analyze($surveyLoan['id'], $analyst->id, ['survey_result' => '']);
            $this->fail('Analyzing without a survey should fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Survei wajib', $exception->getMessage());
        }
    }

    public function test_payment_creates_a_balanced_journal(): void
    {
        $service = app(LnsService::class);
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $loan = Loan::query()->where('status', 'Aktif')->firstOrFail();
        $installment = $loan->installments()->where('status', 'Belum Lunas')->firstOrFail();
        $outstandingBefore = (float) $loan->outstanding;

        $result = $service->recordPayment($loan->id, [
            'installment_id' => $installment->id,
            'amount' => (float) $installment->amount,
            'reference' => 'PAY-BALANCED-TEST',
        ], $teller->id);

        $loan->refresh();

        $this->assertEqualsWithDelta($outstandingBefore - (float) $installment->principal, (float) $loan->outstanding, 0.01);

        $journal = Journal::query()->where('reference', 'PAY-'.$result['id'])->firstOrFail();

        $this->assertEqualsWithDelta((float) $journal->lines()->sum('debit'), (float) $journal->lines()->sum('credit'), 0.01);
    }

    public function test_overpayment_is_applied_to_the_next_installment(): void
    {
        $service = app(LnsService::class);
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $loan = Loan::query()->where('status', 'Aktif')->firstOrFail();
        $installments = $loan->installments()->where('status', 'Belum Lunas')->orderBy('number')->get();
        $installment = $installments->first();
        $nextInstallment = $installments->get(1);
        $outstandingBefore = (float) $loan->outstanding;

        $result = $service->recordPayment($loan->id, [
            'installment_id' => $installment->id,
            'amount' => (float) $installment->amount + 500,
            'reference' => 'PAY-OVER-TEST',
        ], $teller->id);

        $loan->refresh();

        $this->assertEqualsWithDelta(0.0, (float) $result['advance_amount'], 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $loan->advance_balance, 0.01);
        $this->assertEqualsWithDelta($outstandingBefore - (float) $installment->principal, (float) $loan->outstanding, 0.01);
        $this->assertSame('Lunas', $installment->refresh()->status);
        $this->assertSame('Sebagian', $nextInstallment->refresh()->status);
        $this->assertEqualsWithDelta(500.0, (float) $nextInstallment->paid_interest, 0.01);

        $journal = Journal::query()->where('reference', 'PAY-'.$result['id'])->firstOrFail();
        $this->assertEqualsWithDelta((float) $journal->lines()->sum('debit'), (float) $journal->lines()->sum('credit'), 0.01);
    }

    public function test_payment_beyond_total_outstanding_is_credited_as_advance(): void
    {
        $service = app(LnsService::class);
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $loan = Loan::query()->where('status', 'Aktif')->firstOrFail();
        $remainingDue = round($loan->installments()
            ->whereIn('status', ['Belum Lunas', 'Sebagian'])
            ->get()
            ->sum(fn ($installment): float => $installment->remainingAmount()), 2);

        app(BankingService::class)->topUp(
            app(BankingService::class)->ensureCustomerAccount($loan->customer),
            $remainingDue + 500,
            'Top up untuk pengujian pembayaran lebih bayar.',
            $teller->id,
        );

        $result = $service->recordPayment($loan->id, [
            'amount' => $remainingDue + 500,
            'reference' => 'PAY-ADVANCE-TEST',
        ], $teller->id);

        $loan->refresh();

        $this->assertEqualsWithDelta(500.0, (float) $result['advance_amount'], 0.01);
        $this->assertEqualsWithDelta(500.0, (float) $loan->advance_balance, 0.01);
        $this->assertSame('Lunas', $result['status']);
        $this->assertEqualsWithDelta(0.0, (float) $loan->outstanding, 0.01);

        $journal = Journal::query()->where('reference', 'PAY-'.$result['id'])->with('lines.account')->firstOrFail();
        $advanceLine = $journal->lines->first(fn ($line): bool => $line->account?->code === '2000');
        $this->assertEqualsWithDelta(500.0, (float) $advanceLine?->credit, 0.01);
        $this->assertEqualsWithDelta((float) $journal->lines()->sum('debit'), (float) $journal->lines()->sum('credit'), 0.01);
    }

    public function test_seeded_active_loan_and_journal_are_consistent(): void
    {
        $loan = Loan::query()->where('status', 'Aktif')->firstOrFail();
        $installments = $loan->installments()->orderBy('number')->get();

        $this->assertCount(24, $installments);
        $this->assertSame(5, $installments->where('status', 'Lunas')->count());

        $remainingPrincipal = round((float) $installments->where('status', 'Belum Lunas')->sum('principal'), 2);
        $this->assertEqualsWithDelta($remainingPrincipal, (float) $loan->outstanding, 0.01);

        $journal = Journal::query()
            ->where('reference', 'DISB-'.$loan->id)
            ->with('lines.account')
            ->firstOrFail();

        $receivable = $journal->lines->first(fn ($line): bool => $line->account?->code === '1300');
        $cash = $journal->lines->first(fn ($line): bool => $line->account?->code === '1000');

        $this->assertEqualsWithDelta((float) $loan->amount, (float) $receivable?->debit, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $receivable?->credit, 0.01);
        $this->assertEqualsWithDelta((float) $loan->amount, (float) $cash?->credit, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $cash?->debit, 0.01);
    }

    public function test_employment_threshold_is_configurable(): void
    {
        $service = app(LnsService::class);
        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $customer = Customer::query()->where('channel_user_id', 1)->firstOrFail();
        $customer->update(['occupation' => 'Analis Statistik']);

        $loan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 6,
        ]);
        $service->verify($loan['id'], $officer->id, 'Diteruskan', null);
        $analysis = $service->analyze($loan['id'], $analyst->id, [
            'survey_result' => 'Survey lapangan selesai.',
            'collateral' => 'Deposito',
        ]);

        $this->assertFalse($analysis['employment_ok']);
        $this->assertSame('Tidak Layak', $analysis['recommendation']);

        SystemParameter::query()
            ->where('key', 'employment_allowed')
            ->update(['value' => 'Karyawan Swasta,Analis Statistik']);

        $secondLoan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 6,
        ]);
        $service->verify($secondLoan['id'], $officer->id, 'Diteruskan', null);
        $secondAnalysis = $service->analyze($secondLoan['id'], $analyst->id, [
            'survey_result' => 'Survey lapangan selesai.',
            'collateral' => 'Deposito',
        ]);

        $this->assertTrue($secondAnalysis['employment_ok']);
        $this->assertSame('Layak', $secondAnalysis['recommendation']);
    }

    public function test_collectibility_threshold_is_configurable(): void
    {
        $service = app(LnsService::class);
        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $customer = Customer::query()->where('channel_user_id', 1)->firstOrFail();
        $customer->update(['collectibility' => 'Kurang Lancar']);

        $loan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 6,
        ]);
        $service->verify($loan['id'], $officer->id, 'Diteruskan', null);
        $analysis = $service->analyze($loan['id'], $analyst->id, [
            'survey_result' => 'Survey lapangan selesai.',
            'collateral' => 'Deposito',
        ]);

        $this->assertFalse($analysis['collectibility_ok']);
        $this->assertSame('Tidak Layak', $analysis['recommendation']);

        SystemParameter::query()->where('key', 'collectibility_allowed')->update(['value' => 'Lancar,Kurang Lancar']);

        $secondLoan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 6,
        ]);
        $service->verify($secondLoan['id'], $officer->id, 'Diteruskan', null);
        $secondAnalysis = $service->analyze($secondLoan['id'], $analyst->id, [
            'survey_result' => 'Survey lapangan selesai.',
            'collateral' => 'Deposito',
        ]);

        $this->assertTrue($secondAnalysis['collectibility_ok']);
    }

    public function test_employment_fields_and_loan_purpose_are_persisted(): void
    {
        $service = app(CisService::class);
        $profile = $service->updateProfile(1, [
            'work_duration' => 6,
            'monthly_income' => 9500000,
            'monthly_expense' => 3200000,
        ]);

        $this->assertSame(6, $profile['work_duration']);
        $this->assertEquals(9500000.0, (float) $profile['monthly_income']);
        $this->assertEquals(3200000.0, (float) $profile['monthly_expense']);

        $loan = app(LnsService::class)->createLoan(1, [
            'product_id' => 1,
            'amount' => 10000000,
            'tenor_months' => 12,
            'purpose' => 'Renovasi rumah',
        ]);

        $this->assertSame('Renovasi rumah', $loan['purpose']);
    }

    public function test_loan_detail_includes_status_timeline_and_rejection_reason(): void
    {
        $service = app(LnsService::class);
        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();

        $loan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 6,
            'purpose' => 'Modal usaha',
        ]);

        $submitted = $service->loan(1, $loan['id']);
        $this->assertSame('done', $submitted['timeline'][0]['state']);
        $this->assertSame('current', $submitted['timeline'][1]['state']);
        $this->assertNull($submitted['rejection_reason']);

        $service->verify($loan['id'], $officer->id, 'Tolak', 'Dokumen tidak sesuai.');

        $rejected = $service->loan(1, $loan['id']);
        $this->assertSame('rejected', $rejected['timeline'][1]['state']);
        $this->assertSame('Dokumen tidak sesuai.', $rejected['rejection_reason']);
        $this->assertSame('Dokumen tidak sesuai.', $rejected['timeline'][1]['note']);
    }

    public function test_active_loan_timeline_marks_all_stages_done(): void
    {
        $loan = Loan::query()->where('status', 'Aktif')->firstOrFail();

        $detail = app(LnsService::class)->loan(1, $loan->id);

        $this->assertCount(6, $detail['timeline']);
        $this->assertTrue(collect($detail['timeline'])->every(fn (array $step): bool => $step['state'] === 'done'));
    }
}
