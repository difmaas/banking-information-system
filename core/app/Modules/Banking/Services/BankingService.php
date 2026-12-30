<?php

namespace App\Modules\Banking\Services;

use App\Models\SystemParameter;
use App\Models\User;
use App\Modules\Banking\Models\BankAccount;
use App\Modules\Banking\Models\CustomerAccount;
use App\Modules\Banking\Models\FundTransfer;
use App\Modules\Cis\Models\Customer;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\Payment;
use App\Modules\Lns\Models\PaymentReversal;
use App\Services\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class BankingService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function bankAccount(): BankAccount
    {
        $account = BankAccount::query()->where('is_active', true)->orderBy('id')->first();

        if ($account === null) {
            throw new RuntimeException('Rekening bank operasional belum dikonfigurasi.');
        }

        return $account;
    }

    public function lockBankAccount(): BankAccount
    {
        $account = BankAccount::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($account === null) {
            throw new RuntimeException('Rekening bank operasional belum dikonfigurasi.');
        }

        return $account;
    }

    public function availableBankBalance(?BankAccount $account = null): float
    {
        $account ??= $this->bankAccount();

        return $account->availableBalance();
    }

    public function assertBankSufficient(BankAccount $account, float $amount): void
    {
        $available = $account->availableBalance();

        if (round($available, 2) + 0.001 < round($amount, 2)) {
            throw new RuntimeException(
                'Dana bank tidak mencukupi. Dana tersedia Rp '
                .number_format($available, 2, ',', '.')
                .', dibutuhkan Rp '
                .number_format($amount, 2, ',', '.').'.'
            );
        }
    }

    public function ensureCustomerAccount(Customer $customer): CustomerAccount
    {
        $accountNumber = '8808'.str_pad((string) $customer->id, 8, '0', STR_PAD_LEFT);

        return CustomerAccount::query()->firstOrCreate(
            ['customer_id' => $customer->id],
            [
                'bank_name' => 'Bank Mitra',
                'account_number' => $accountNumber,
                'account_holder_name' => $customer->name,
                'balance' => 0,
                'is_active' => true,
            ],
        );
    }

    public function lockCustomerAccount(Customer $customer): CustomerAccount
    {
        $this->ensureCustomerAccount($customer);

        return CustomerAccount::query()
            ->where('customer_id', $customer->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function assertCustomerSufficient(CustomerAccount $account, float $amount): void
    {
        $available = round((float) $account->balance, 2);

        if ($available + 0.001 < round($amount, 2)) {
            throw new RuntimeException(
                'Saldo rekening nasabah tidak mencukupi. Saldo tersedia Rp '
                .number_format($available, 2, ',', '.')
                .', dibutuhkan Rp '
                .number_format($amount, 2, ',', '.').'.'
            );
        }
    }

    public function recordDisbursement(Loan $loan, BankAccount $bank, int $actorId): FundTransfer
    {
        $reference = 'TF-DISB-'.$loan->id;
        $existing = FundTransfer::query()->where('reference', $reference)->first();

        if ($existing !== null) {
            return $existing;
        }

        $customer = Customer::query()->findOrFail($loan->customer_id);
        $account = $this->lockCustomerAccount($customer);
        $amount = round((float) $loan->amount, 2);

        $account->balance = round((float) $account->balance + $amount, 2);
        $account->save();

        $transfer = FundTransfer::query()->create([
            'reference' => $reference,
            'type' => 'disbursement',
            'direction' => 'in',
            'bank_account_id' => $bank->id,
            'customer_account_id' => $account->id,
            'loan_id' => $loan->id,
            'payment_id' => null,
            'amount' => $amount,
            'bank_balance_after' => $this->availableBankBalance($bank),
            'customer_balance_after' => $account->balance,
            'description' => 'Pencairan kredit #'.$loan->id.' ke rekening nasabah.',
            'transferred_at' => $loan->disbursed_at ?? now(),
            'created_by' => $actorId,
        ]);

        $this->audit->log('bank.disbursement_transferred', FundTransfer::class, $transfer->id, [
            'loan_id' => $loan->id,
            'amount' => $amount,
            'reference' => $reference,
        ], $actorId);

        return $transfer;
    }

    public function recordPayment(
        Loan $loan,
        Payment $payment,
        BankAccount $bank,
        CustomerAccount $account,
        ?int $actorId,
    ): FundTransfer {
        $reference = 'TF-PAY-'.$payment->id;
        $existing = FundTransfer::query()->where('reference', $reference)->first();

        if ($existing !== null) {
            return $existing;
        }

        $amount = round((float) $payment->amount, 2);
        $account->balance = round((float) $account->balance - $amount, 2);
        $account->save();

        $transfer = FundTransfer::query()->create([
            'reference' => $reference,
            'type' => 'payment',
            'direction' => 'out',
            'bank_account_id' => $bank->id,
            'customer_account_id' => $account->id,
            'loan_id' => $loan->id,
            'payment_id' => $payment->id,
            'amount' => $amount,
            'bank_balance_after' => $this->availableBankBalance($bank),
            'customer_balance_after' => $account->balance,
            'description' => 'Pembayaran kredit #'.$loan->id.' dari rekening nasabah.',
            'transferred_at' => $payment->paid_at ?? now(),
            'created_by' => $actorId,
        ]);

        $this->audit->log('bank.payment_transferred', FundTransfer::class, $transfer->id, [
            'loan_id' => $loan->id,
            'payment_id' => $payment->id,
            'amount' => $amount,
            'reference' => $reference,
        ], $actorId);

        return $transfer;
    }

    public function recordReversal(
        Loan $loan,
        Payment $payment,
        PaymentReversal $reversal,
        BankAccount $bank,
        CustomerAccount $account,
        int $actorId,
    ): FundTransfer {
        $reference = 'TF-REV-'.$payment->id;
        $existing = FundTransfer::query()->where('reference', $reference)->first();

        if ($existing !== null) {
            return $existing;
        }

        $amount = round((float) $reversal->amount, 2);
        $account->balance = round((float) $account->balance + $amount, 2);
        $account->save();

        $transfer = FundTransfer::query()->create([
            'reference' => $reference,
            'type' => 'reversal',
            'direction' => 'in',
            'bank_account_id' => $bank->id,
            'customer_account_id' => $account->id,
            'loan_id' => $loan->id,
            'payment_id' => $payment->id,
            'amount' => $amount,
            'bank_balance_after' => $this->availableBankBalance($bank),
            'customer_balance_after' => $account->balance,
            'description' => 'Pembalikan pembayaran kredit #'.$loan->id.'.',
            'transferred_at' => $reversal->reversed_at ?? now(),
            'created_by' => $actorId,
        ]);

        $this->audit->log('bank.reversal_transferred', FundTransfer::class, $transfer->id, [
            'loan_id' => $loan->id,
            'payment_id' => $payment->id,
            'amount' => $amount,
            'reference' => $reference,
        ], $actorId);

        return $transfer;
    }

    public function topUp(CustomerAccount $account, float $amount, string $description, int $actorId): FundTransfer
    {
        if (round($amount, 2) <= 0) {
            throw new RuntimeException('Nominal top up harus lebih dari nol.');
        }

        $transfer = DB::transaction(function () use ($account, $amount, $description, $actorId): FundTransfer {
            $locked = CustomerAccount::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();
            $locked->balance = round((float) $locked->balance + $amount, 2);
            $locked->save();

            $transfer = FundTransfer::query()->create([
                'reference' => 'TF-TOP-'.strtoupper(Str::random(10)),
                'type' => 'topup',
                'direction' => 'in',
                'bank_account_id' => null,
                'customer_account_id' => $locked->id,
                'loan_id' => null,
                'payment_id' => null,
                'amount' => round($amount, 2),
                'bank_balance_after' => null,
                'customer_balance_after' => $locked->balance,
                'description' => $description !== '' ? $description : 'Top up saldo rekening nasabah.',
                'transferred_at' => now(),
                'created_by' => $actorId,
            ]);

            $this->audit->log('bank.account_topped_up', FundTransfer::class, $transfer->id, [
                'customer_account_id' => $locked->id,
                'amount' => round($amount, 2),
                'reference' => $transfer->reference,
            ], $actorId);

            return $transfer;
        });

        $account->refresh();

        return $transfer;
    }

    /**
     * @return array<string, mixed>
     */
    public function accountDetails(int $channelUserId): array
    {
        $customer = Customer::query()->where('channel_user_id', $channelUserId)->firstOrFail();
        $account = $this->ensureCustomerAccount($customer);
        $transfers = $account->transfers()
            ->orderByDesc('transferred_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return [
            'bank_name' => $account->bank_name,
            'account_number' => $account->account_number,
            'account_holder_name' => $account->account_holder_name,
            'balance' => round((float) $account->balance, 2),
            'mutations' => $transfers->map(fn (FundTransfer $transfer): array => $this->transferArray($transfer))->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function bankSummary(): array
    {
        $bank = $this->bankAccount();
        $transfers = FundTransfer::query()
            ->where('bank_account_id', $bank->id)
            ->with(['loan.customer', 'payment'])
            ->orderByDesc('transferred_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return [
            'name' => $bank->name,
            'bank_name' => $bank->bank_name,
            'account_number' => $bank->account_number,
            'gl_account_code' => $bank->gl_account_code,
            'balance' => $this->availableBankBalance($bank),
            'initial_balance' => (float) SystemParameter::value('bank_initial_balance', 0),
            'total_disbursed' => (float) FundTransfer::query()->where('type', 'disbursement')->sum('amount'),
            'total_payments' => (float) FundTransfer::query()->where('type', 'payment')->sum('amount'),
            'total_reversals' => (float) FundTransfer::query()->where('type', 'reversal')->sum('amount'),
            'mutations' => $transfers->map(fn (FundTransfer $transfer): array => $this->transferArray($transfer, true))->all(),
        ];
    }

    /**
     * @return Collection<int, FundTransfer>
     */
    public function recentCustomerTransfers(CustomerAccount $account, int $limit = 50): Collection
    {
        return $account->transfers()
            ->orderByDesc('transferred_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function transferArray(FundTransfer $transfer, bool $forBank = false): array
    {
        $typeLabel = $transfer->typeLabel();
        $directionLabel = $transfer->direction === 'in' ? 'Masuk' : 'Keluar';

        if ($forBank) {
            $directionLabel = $transfer->direction === 'in' ? 'Dana Keluar' : 'Dana Masuk';
        }

        return [
            'id' => $transfer->id,
            'reference' => $transfer->reference,
            'type' => $transfer->type,
            'type_label' => $typeLabel,
            'direction' => $transfer->direction,
            'direction_label' => $directionLabel,
            'amount' => round((float) $transfer->amount, 2),
            'bank_balance_after' => $transfer->bank_balance_after === null ? null : round((float) $transfer->bank_balance_after, 2),
            'balance_after' => $transfer->customer_balance_after === null ? null : round((float) $transfer->customer_balance_after, 2),
            'description' => $transfer->description,
            'loan_id' => $transfer->loan_id,
            'payment_id' => $transfer->payment_id,
            'transferred_at' => $transfer->transferred_at?->toISOString(),
        ];
    }
}
