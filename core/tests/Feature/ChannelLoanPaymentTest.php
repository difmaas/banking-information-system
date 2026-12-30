<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Modules\Banking\Models\FundTransfer;
use App\Modules\Banking\Services\BankingService;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\Payment;
use App\Modules\Lns\Services\LnsService;
use App\Modules\Lns\Services\LnsServicingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ChannelLoanPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.core.service_token' => 'test-token',
            'services.core.hmac_secret' => 'test-secret',
        ]);
    }

    public function test_channel_payment_debits_customer_account_without_teller(): void
    {
        $loan = $this->createActiveLoan(6000000);
        $installment = $loan->installments()->orderBy('number')->firstOrFail();
        $banking = app(BankingService::class);
        $account = $banking->ensureCustomerAccount($loan->customer);
        $bankBefore = $banking->availableBankBalance();
        $customerBefore = (float) $account->balance;
        $amount = (float) $installment->amount;

        $response = $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payments", [
            'installment_id' => $installment->id,
            'amount' => $amount,
        ]);

        $response->assertCreated()
            ->assertJsonPath('installment_number', 1)
            ->assertJsonPath('status', 'Aktif');

        $payment = Payment::query()->findOrFail($response->json('id'));
        $transfer = FundTransfer::query()->where('reference', 'TF-PAY-'.$payment->id)->firstOrFail();
        $audit = AuditLog::query()
            ->where('action', 'loan.payment_recorded')
            ->where('subject_id', $loan->id)
            ->firstOrFail();

        $this->assertStringStartsWith('CHN-', $payment->reference);
        $this->assertNull($payment->teller_id);
        $this->assertSame('payment', $transfer->type);
        $this->assertNull($transfer->created_by);
        $this->assertEqualsWithDelta($customerBefore - $amount, (float) $account->refresh()->balance, 0.01);
        $this->assertEqualsWithDelta($bankBefore + $amount, $banking->availableBankBalance(), 0.01);
        $this->assertSame(1, $audit->meta['channel_user_id']);
        $this->assertNull($audit->user_id);
    }

    public function test_channel_payment_rejects_another_customers_loan(): void
    {
        $loan = $this->createActiveLoan(6000000);

        $this->signedRequest('POST', "/api/internal/v1/customers/2/loans/{$loan->id}/payments", [
            'amount' => 100000,
        ])
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');

        $this->assertSame(0, Payment::query()->where('loan_id', $loan->id)->count());
    }

    public function test_channel_payment_rejects_installment_from_another_loan(): void
    {
        $loan = $this->createActiveLoan(6000000);
        $otherLoan = $this->createActiveLoan(5000000);
        $otherInstallment = $otherLoan->installments()->orderBy('number')->firstOrFail();

        $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payments", [
            'installment_id' => $otherInstallment->id,
            'amount' => (float) $otherInstallment->amount,
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Angsuran tidak ditemukan pada pinjaman ini.');

        $this->assertSame(0, Payment::query()->where('loan_id', $loan->id)->count());
        $this->assertSame(0, Payment::query()->where('loan_id', $otherLoan->id)->count());
    }

    public function test_channel_payment_is_blocked_when_customer_balance_is_insufficient(): void
    {
        $loan = $this->createActiveLoan(6000000);
        $account = app(BankingService::class)->ensureCustomerAccount($loan->customer);
        $account->update(['balance' => 0]);

        $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payments", [
            'amount' => 100000,
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Saldo rekening nasabah tidak mencukupi. Saldo tersedia Rp 0,00, dibutuhkan Rp 100.000,00.');

        $this->assertSame(0, Payment::query()->where('loan_id', $loan->id)->count());
        $this->assertFalse(FundTransfer::query()->where('loan_id', $loan->id)->where('type', 'payment')->exists());
    }

    public function test_channel_payment_overpayment_becomes_advance_balance(): void
    {
        $loan = $this->createActiveLoan(6000000);
        $account = app(BankingService::class)->ensureCustomerAccount($loan->customer);
        $account->update(['balance' => 50000000]);
        $totalDue = round($loan->installments()->get()->sum(fn ($installment): float => $installment->remainingAmount()), 2);
        $amount = $totalDue + 50000;
        $customerBefore = (float) $account->balance;

        $response = $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payments", [
            'amount' => $amount,
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'Lunas');

        $this->assertEqualsWithDelta(50000.0, (float) $response->json('advance_amount'), 0.01);
        $loan->refresh();
        $this->assertEqualsWithDelta(50000.0, (float) $loan->advance_balance, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $loan->outstanding, 0.01);
        $this->assertEqualsWithDelta($customerBefore - $amount, (float) $account->refresh()->balance, 0.01);
    }

    public function test_channel_can_fetch_payoff_quote_and_pay_off_loan_once(): void
    {
        $loan = $this->createActiveLoan(6000000);
        $loan->update(['accrued_interest' => 15000, 'penalty_outstanding' => 2500]);
        $banking = app(BankingService::class);
        $account = $banking->ensureCustomerAccount($loan->customer);
        $account->update(['balance' => 50000000]);
        $customerBefore = (float) $account->balance;
        $bankBefore = $banking->availableBankBalance();

        $quote = $this->signedRequest('GET', "/api/internal/v1/customers/1/loans/{$loan->id}/payoff-quote")
            ->assertOk()
            ->assertJsonPath('loan_id', $loan->id);

        $total = (float) $quote->json('total');
        $this->assertEqualsWithDelta(6017500.0, $total, 0.01);

        $headers = ['HTTP_IDEMPOTENCY_KEY' => (string) Str::uuid()];
        $first = $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payoff", [], $headers);
        $second = $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payoff", [], $headers);

        $first->assertOk()
            ->assertJsonPath('status', 'Lunas');
        $this->assertEqualsWithDelta($total, (float) $first->json('amount'), 0.01);
        $second->assertOk()
            ->assertHeader('Idempotent-Replay', 'true');

        $payment = Payment::query()->where('loan_id', $loan->id)->firstOrFail();
        $this->assertSame('payoff', $payment->type);
        $this->assertStringStartsWith('CHN-PAYOFF-', $payment->reference);
        $this->assertSame($first->json('id'), $second->json('id'));
        $this->assertSame(1, Payment::query()->where('loan_id', $loan->id)->count());
        $this->assertEqualsWithDelta($customerBefore - $total, (float) $account->refresh()->balance, 0.01);
        $this->assertEqualsWithDelta($bankBefore + $total, $banking->availableBankBalance(), 0.01);
        $this->assertSame('Lunas', $loan->refresh()->status);
    }

    public function test_channel_payoff_rejects_another_customers_loan(): void
    {
        $loan = $this->createActiveLoan(6000000);

        $this->signedRequest('GET', "/api/internal/v1/customers/2/loans/{$loan->id}/payoff-quote")
            ->assertNotFound();
        $this->signedRequest('POST', "/api/internal/v1/customers/2/loans/{$loan->id}/payoff")
            ->assertNotFound();

        $this->assertSame(0, Payment::query()->where('loan_id', $loan->id)->count());
        $this->assertSame('Aktif', $loan->refresh()->status);
    }

    public function test_channel_payment_supports_multiple_installments_starting_from_oldest(): void
    {
        $loan = $this->createActiveLoan(6000000);
        $account = app(BankingService::class)->ensureCustomerAccount($loan->customer);
        $account->update(['balance' => 50000000]);
        $installments = $loan->installments()->orderBy('number')->get();
        $first = $installments[0];
        $second = $installments[1];
        $third = $installments[2];
        $amount = round($first->totalOutstanding() + 150000, 2);

        $response = $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payments", [
            'installment_ids' => [$second->id, $first->id],
            'amount' => $amount,
        ]);

        $response->assertCreated()
            ->assertJsonPath('installment_number', 1)
            ->assertJsonPath('installment_numbers', [1, 2])
            ->assertJsonPath('advance_amount', '0.00');

        $this->assertSame('Lunas', $first->refresh()->status);
        $this->assertSame('Sebagian', $second->refresh()->status);
        $this->assertSame('Belum Lunas', $third->refresh()->status);
        $payment = Payment::query()->findOrFail($response->json('id'));
        $this->assertSame(
            [$first->id, $second->id],
            $payment->allocations()->whereNotNull('installment_id')->distinct()->orderBy('installment_id')->pluck('installment_id')->all(),
        );

        $this->signedRequest('GET', "/api/internal/v1/customers/1/loans/{$loan->id}/payments")
            ->assertOk()
            ->assertJsonPath('0.installment_number', 1)
            ->assertJsonPath('0.installment_numbers', [1, 2]);
    }

    public function test_channel_payment_requires_oldest_contiguous_installments(): void
    {
        $loan = $this->createActiveLoan(6000000);
        $installments = $loan->installments()->orderBy('number')->get();

        $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payments", [
            'installment_ids' => [$installments[1]->id],
            'amount' => 200000,
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pembayaran harus dimulai dari angsuran tertua dan berurutan.');

        $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payments", [
            'installment_ids' => [$installments[0]->id, $installments[2]->id],
            'amount' => 200000,
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pembayaran harus dimulai dari angsuran tertua dan berurutan.');

        $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payments", [
            'installment_id' => $installments[1]->id,
            'amount' => 200000,
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pembayaran harus dimulai dari angsuran tertua dan berurutan.');

        $this->assertSame(0, Payment::query()->where('loan_id', $loan->id)->count());
    }

    public function test_channel_payment_enforces_minimum_except_full_settlement_below_minimum(): void
    {
        $loan = $this->createActiveLoan(6000000);
        $first = $loan->installments()->orderBy('number')->firstOrFail();

        $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payments", [
            'installment_ids' => [$first->id],
            'amount' => 50000,
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Minimal pembayaran angsuran adalah Rp 100.000, kecuali pelunasan penuh tagihan di bawah Rp 100.000.');

        $this->assertSame(0, Payment::query()->where('loan_id', $loan->id)->count());

        $first->update([
            'amount' => 80000,
            'principal' => 80000,
            'interest' => 0,
            'paid_principal' => 0,
            'paid_interest' => 0,
            'penalty_outstanding' => 0,
        ]);

        $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payments", [
            'installment_ids' => [$first->id],
            'amount' => 80000,
        ])
            ->assertCreated()
            ->assertJsonPath('installment_number', 1)
            ->assertJsonPath('advance_amount', '0.00');

        $this->assertSame('Lunas', $first->refresh()->status);
    }

    public function test_channel_installments_expose_overdue_state_and_payment_refreshes_delinquency(): void
    {
        $loan = $this->createActiveLoan(6000000);
        $first = $loan->installments()->orderBy('number')->firstOrFail();
        $first->update(['due_date' => now()->subDays(3)->toDateString()]);

        $this->signedRequest('GET', "/api/internal/v1/customers/1/loans/{$loan->id}/installments")
            ->assertOk()
            ->assertJsonPath('0.is_overdue', true)
            ->assertJsonPath('0.days_past_due', 3)
            ->assertJsonPath('1.is_overdue', false);

        app(LnsServicingService::class)->processDaily(now()->toDateString());
        $loan->refresh();
        $this->assertSame(3, $loan->days_past_due);

        $first->refresh();
        $this->signedRequest('POST', "/api/internal/v1/customers/1/loans/{$loan->id}/payments", [
            'installment_ids' => [$first->id],
            'amount' => $first->totalOutstanding(),
        ])->assertCreated();

        $loan->refresh();
        $this->assertSame(0, $loan->days_past_due);
        $this->assertSame('Lancar', $loan->collectibility);
    }

    private function createActiveLoan(float $amount): Loan
    {
        $service = app(LnsService::class);
        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $approver = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $disburser = User::query()->where('email', 'teller2@bis.test')->firstOrFail();

        $loan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => $amount,
            'tenor_months' => 6,
            'purpose' => 'Testing channel payment',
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
        $service->disburse($loan['id'], $disburser->id);

        return Loan::query()->findOrFail($loan['id']);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $extraHeaders
     */
    private function signedRequest(string $method, string $path, array $payload = [], array $extraHeaders = []): TestResponse
    {
        $body = $payload === [] ? '' : json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $nonce = (string) Str::uuid();
        $signature = hash_hmac('sha256', $method.'|'.$path.'|'.$timestamp.'|'.$nonce.'|'.$body, 'test-secret');

        $headers = array_merge([
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SERVICE_TOKEN' => 'test-token',
            'HTTP_X_TIMESTAMP' => $timestamp,
            'HTTP_X_NONCE' => $nonce,
            'HTTP_X_SIGNATURE' => $signature,
            'HTTP_X_ACTOR_ID' => '1',
            'HTTP_IDEMPOTENCY_KEY' => (string) Str::uuid(),
        ], $extraHeaders);

        return $this->call($method, $path, [], [], [], $headers, $body);
    }
}
