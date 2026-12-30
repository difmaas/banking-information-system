<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Banking\Models\BankAccount;
use App\Modules\Banking\Models\CustomerAccount;
use App\Modules\Banking\Models\FundTransfer;
use App\Modules\Banking\Services\BankingService;
use App\Modules\Cis\Models\Customer;
use App\Modules\Cis\Services\CisService;
use App\Modules\Gls\Models\Journal;
use App\Modules\Gls\Services\GlsService;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\Payment;
use App\Modules\Lns\Services\LnsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class BankingFlowTest extends TestCase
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

    public function test_seeded_bank_and_customer_accounts_are_consistent(): void
    {
        $bank = app(BankingService::class)->bankAccount();
        $account = CustomerAccount::query()->where('customer_id', 1)->firstOrFail();
        $payments = (float) FundTransfer::query()->where('type', 'payment')->sum('amount');
        $expectedBank = 1000000000 - 25000000 + $payments;

        $this->assertSame('1000000001', $bank->account_number);
        $this->assertEqualsWithDelta($expectedBank, $bank->availableBalance(), 0.01);
        $this->assertSame('880800000001', $account->account_number);
        $this->assertSame(6, FundTransfer::query()->where('customer_account_id', $account->id)->count());

        $netCustomer = (float) FundTransfer::query()
            ->where('customer_account_id', $account->id)
            ->get()
            ->sum(fn (FundTransfer $transfer): float => $transfer->direction === 'in' ? (float) $transfer->amount : -(float) $transfer->amount);
        $this->assertEqualsWithDelta($netCustomer, (float) $account->balance, 0.01);
    }

    public function test_disbursement_transfers_funds_to_customer_account(): void
    {
        $loan = $this->createLoanReadyForDisbursement(5000000);
        $banking = app(BankingService::class);
        $bank = $banking->bankAccount();
        $account = $banking->ensureCustomerAccount($loan->customer);
        $bankBefore = $bank->availableBalance();
        $accountBefore = (float) $account->balance;
        $disburser = User::query()->where('email', 'teller2@bis.test')->firstOrFail();

        app(LnsService::class)->disburse($loan->id, $disburser->id);

        $account->refresh();
        $transfer = FundTransfer::query()->where('reference', 'TF-DISB-'.$loan->id)->firstOrFail();
        $journal = Journal::query()->where('reference', 'DISB-'.$loan->id)->firstOrFail();

        $this->assertSame($loan->id, $transfer->loan_id);
        $this->assertSame('disbursement', $transfer->type);
        $this->assertSame('in', $transfer->direction);
        $this->assertEqualsWithDelta(5000000.0, (float) $transfer->amount, 0.01);
        $this->assertEqualsWithDelta($accountBefore + 5000000, (float) $account->balance, 0.01);
        $this->assertEqualsWithDelta($accountBefore + 5000000, (float) $transfer->customer_balance_after, 0.01);
        $this->assertEqualsWithDelta($bankBefore - 5000000, $bank->availableBalance(), 0.01);
        $this->assertSame('Aktif', $loan->refresh()->status);
        $this->assertEqualsWithDelta((float) $journal->lines()->sum('debit'), (float) $journal->lines()->sum('credit'), 0.01);
    }

    public function test_disbursement_is_blocked_when_bank_funds_are_insufficient(): void
    {
        $loan = $this->createLoanReadyForDisbursement(5000000);
        $bank = app(BankingService::class)->bankAccount();
        $available = $bank->availableBalance();

        app(GlsService::class)->postJournal(
            'TEST-DRAIN-BANK',
            'Pengujian dana bank tidak mencukupi.',
            'test',
            999999,
            [
                ['account_code' => '3000', 'debit' => $available, 'credit' => 0],
                ['account_code' => '1000', 'debit' => 0, 'credit' => $available],
            ],
        );

        $disburser = User::query()->where('email', 'teller2@bis.test')->firstOrFail();

        try {
            app(LnsService::class)->disburse($loan->id, $disburser->id);
            $this->fail('Disbursement should fail when bank funds are insufficient.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Dana bank tidak mencukupi', $exception->getMessage());
        }

        $this->assertSame('Disetujui', $loan->refresh()->status);
        $this->assertDatabaseMissing('fund_transfers', ['reference' => 'TF-DISB-'.$loan->id]);
        $this->assertDatabaseMissing('journals', ['reference' => 'DISB-'.$loan->id]);
        $this->assertDatabaseMissing('installments', ['loan_id' => $loan->id]);
    }

    public function test_payment_debits_customer_account_and_reversal_restores_it(): void
    {
        $loan = $this->createActiveLoan(6000000);
        $service = app(LnsService::class);
        $banking = app(BankingService::class);
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $komite = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $installment = $loan->installments()->orderBy('number')->firstOrFail();
        $account = $banking->ensureCustomerAccount($loan->customer);
        $bankBefore = $banking->availableBankBalance();
        $customerBefore = (float) $account->balance;
        $amount = (float) $installment->amount;

        $result = $service->recordPayment($loan->id, [
            'installment_id' => $installment->id,
            'amount' => $amount,
            'reference' => 'PAY-BANK-TEST',
        ], $teller->id);

        $account->refresh();
        $outTransfer = FundTransfer::query()->where('reference', 'TF-PAY-'.$result['id'])->firstOrFail();

        $this->assertSame('payment', $outTransfer->type);
        $this->assertSame('out', $outTransfer->direction);
        $this->assertEqualsWithDelta($customerBefore - $amount, (float) $account->balance, 0.01);
        $this->assertEqualsWithDelta($bankBefore + $amount, $banking->availableBankBalance(), 0.01);

        $service->reversePayment($result['id'], 'Pengujian pembalikan pembayaran', $komite->id);

        $account->refresh();
        $inTransfer = FundTransfer::query()->where('reference', 'TF-REV-'.$result['id'])->firstOrFail();

        $this->assertSame('reversal', $inTransfer->type);
        $this->assertSame('in', $inTransfer->direction);
        $this->assertEqualsWithDelta($customerBefore, (float) $account->balance, 0.01);
        $this->assertEqualsWithDelta($bankBefore, $banking->availableBankBalance(), 0.01);
    }

    public function test_payment_is_blocked_when_customer_balance_is_insufficient(): void
    {
        $loan = $this->createActiveLoan(6000000);
        $service = app(LnsService::class);
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();

        try {
            $service->recordPayment($loan->id, [
                'amount' => 50000000,
                'reference' => 'PAY-INSUFFICIENT-TEST',
            ], $teller->id);
            $this->fail('Payment should fail when customer balance is insufficient.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Saldo rekening nasabah tidak mencukupi', $exception->getMessage());
        }

        $this->assertFalse(Payment::query()->where('reference', 'PAY-INSUFFICIENT-TEST')->exists());
        $this->assertFalse(FundTransfer::query()->where('loan_id', $loan->id)->where('type', 'payment')->exists());
    }

    public function test_topup_increases_customer_balance_without_changing_bank_funds(): void
    {
        $banking = app(BankingService::class);
        $customer = Customer::query()->where('channel_user_id', 1)->firstOrFail();
        $account = $banking->ensureCustomerAccount($customer);
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $accountBefore = (float) $account->balance;
        $bankBefore = $banking->availableBankBalance();

        $transfer = $banking->topUp($account, 250000, 'Top up pengujian', $teller->id);

        $this->assertSame('topup', $transfer->type);
        $this->assertSame('in', $transfer->direction);
        $this->assertNull($transfer->bank_account_id);
        $this->assertEqualsWithDelta($accountBefore + 250000, (float) $account->refresh()->balance, 0.01);
        $this->assertEqualsWithDelta($bankBefore, $banking->availableBankBalance(), 0.01);
    }

    public function test_new_customer_gets_an_account_number_automatically(): void
    {
        $customer = app(CisService::class)->createCustomer(99, [
            'nik' => '3204500000000099',
            'name' => 'Nasabah Rekening Baru',
            'email' => 'rekening.baru@bis.test',
        ]);

        $account = CustomerAccount::query()->where('customer_id', $customer['id'])->firstOrFail();

        $this->assertSame('8808'.str_pad((string) $customer['id'], 8, '0', STR_PAD_LEFT), $account->account_number);
        $this->assertSame('Bank Mitra', $account->bank_name);
    }

    public function test_customer_account_api_returns_balance_and_mutations(): void
    {
        $this->signedRequest('GET', '/api/internal/v1/customers/1/account')
            ->assertOk()
            ->assertJsonPath('bank_name', 'Bank Mitra')
            ->assertJsonPath('account_number', '880800000001')
            ->assertJsonPath('mutations.0.type_label', 'Pembayaran Angsuran');
    }

    private function createLoanReadyForDisbursement(float $amount): Loan
    {
        $service = app(LnsService::class);
        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $approver = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();

        $loan = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => $amount,
            'tenor_months' => 6,
            'purpose' => 'Testing banking flow',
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

        return Loan::query()->findOrFail($loan['id']);
    }

    private function createActiveLoan(float $amount): Loan
    {
        $loan = $this->createLoanReadyForDisbursement($amount);
        $disburser = User::query()->where('email', 'teller2@bis.test')->firstOrFail();
        app(LnsService::class)->disburse($loan->id, $disburser->id);

        return Loan::query()->findOrFail($loan->id);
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
