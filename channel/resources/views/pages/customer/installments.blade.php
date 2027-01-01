<?php

use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use App\Models\OtpChallenge;
use App\Services\OtpService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Angsuran')] class extends Component
{
    public array $loans = [];

    public array $installments = [];

    public int $loanId = 0;

    public bool $showPaymentModal = false;

    public string $paymentMode = 'payment';

    public array $selectedInstallmentIds = [];

    public int $installmentCount = 1;

    public string $paymentAmount = '';

    public string $otpChallengeId = '';

    public string $otpCode = '';

    public string $otpMaskedEmail = '';

    public string $otpExpiresAt = '';

    public string $paymentError = '';

    public string $paymentIdempotencyKey = '';

    public array $account = [];

    public array $payoffQuote = [];

    public array $lastPayment = [];

    public function mount(): void
    {
        $core = app(CoreGateway::class);
        $this->loans = $core->getCustomerLoans(auth()->id());
        $requested = request()->query('loan');

        $this->loanId = $requested !== null
            ? (int) $requested
            : (int) ($this->loans[0]['id'] ?? 0);

        $this->loadInstallments();
    }

    public function updatedLoanId(): void
    {
        $this->lastPayment = [];
        $this->closePaymentModal();
        $this->loadInstallments();
    }

    public function openPaymentModal(int $installmentId): void
    {
        $payable = $this->payableInstallments();
        $payableIds = array_map(fn (array $installment): int => (int) $installment['id'], $payable);
        $position = array_search($installmentId, $payableIds, true);

        if ($position === false) {
            return;
        }

        $this->paymentMode = 'payment';
        $this->payoffQuote = [];
        $this->installmentCount = $position + 1;
        $this->applyInstallmentSelection();
        $this->preparePaymentModal();
    }

    public function updatedInstallmentCount(): void
    {
        $payableCount = count($this->payableInstallments());
        $this->installmentCount = max(1, min((int) $this->installmentCount, max(1, $payableCount)));
        $this->applyInstallmentSelection();
        $this->paymentError = '';
        $this->resetOtpState();
        $this->paymentIdempotencyKey = (string) Str::uuid();
    }

    public function openPayoffModal(): void
    {
        $loan = $this->selectedLoan();

        if (($loan['status'] ?? '') !== 'Aktif') {
            return;
        }

        try {
            $this->payoffQuote = app(CoreGateway::class)->getCustomerLoanPayoffQuote(auth()->id(), $this->loanId);
        } catch (CoreGatewayException $exception) {
            $message = $this->coreMessage($exception, 'Perhitungan pelunasan belum dapat dimuat.');
            $this->dispatch('toast', type: 'error', description: $message);

            return;
        } catch (ConnectionException) {
            $this->dispatch('toast', type: 'error', description: 'Core banking tidak dapat dihubungi. Silakan coba lagi nanti.');

            return;
        }

        $this->paymentMode = 'payoff';
        $this->selectedInstallmentIds = [];
        $this->installmentCount = 1;
        $this->paymentAmount = (string) round((float) ($this->payoffQuote['total'] ?? 0), 2);
        $this->preparePaymentModal();
    }

    public function updatedPaymentAmount(): void
    {
        $this->paymentError = '';
        $this->resetOtpState();
        $this->paymentIdempotencyKey = (string) Str::uuid();
    }

    public function fillFullInstallmentAmount(): void
    {
        if ($this->selectedInstallmentIds === []) {
            return;
        }

        $this->paymentAmount = (string) round($this->selectedInstallmentOutstanding(), 2);
        $this->paymentError = '';
        $this->resetOtpState();
        $this->paymentIdempotencyKey = (string) Str::uuid();
    }

    public function closePaymentModal(): void
    {
        $this->showPaymentModal = false;
        $this->paymentMode = 'payment';
        $this->selectedInstallmentIds = [];
        $this->installmentCount = 1;
        $this->paymentAmount = '';
        $this->resetOtpState();
        $this->paymentError = '';
        $this->paymentIdempotencyKey = '';
        $this->payoffQuote = [];
        $this->resetValidation();
    }

    public function requestPaymentOtp(): void
    {
        $this->paymentError = '';
        $this->resetValidation();

        $payload = $this->validatePaymentContext();

        if ($payload === null) {
            return;
        }

        $otp = app(OtpService::class);
        $user = auth()->user();
        $payloadHash = $otp->payloadHash($payload);
        $wait = $otp->cooldownRemaining($user, OtpService::PURPOSE_TRANSACTION, $payloadHash);

        if ($wait > 0) {
            $this->addError('otpCode', 'Tunggu '.$wait.' detik sebelum mengirim ulang kode.');

            return;
        }

        try {
            $challenge = $otp->issue($user, OtpService::PURPOSE_TRANSACTION, $payload);
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('otpCode', 'Gagal mengirim kode OTP. Silakan coba lagi.');

            return;
        }

        $described = $otp->describe($challenge);
        $this->otpChallengeId = (string) $described['challenge_id'];
        $this->otpMaskedEmail = (string) $described['masked_email'];
        $this->otpExpiresAt = $challenge->expires_at->toISOString();
        $this->otpCode = '';
        $this->resetValidation('otpCode');
        $this->dispatch('toast', type: 'success', description: 'Kode OTP telah dikirim ke email Anda.');
    }

    public function submitPayment(): void
    {
        $this->paymentError = '';
        $this->resetValidation();

        $payload = $this->validatePaymentContext(withOtp: true);

        if ($payload === null) {
            return;
        }

        $challenge = $this->otpChallengeId === ''
            ? null
            : OtpChallenge::query()->find($this->otpChallengeId);
        $otp = app(OtpService::class);
        $user = auth()->user();

        if (
            $challenge === null
            || $challenge->purpose !== OtpService::PURPOSE_TRANSACTION
            || ! $otp->verify($challenge, $this->otpCode, $user, OtpService::PURPOSE_TRANSACTION, $payload)
        ) {
            $this->otpCode = '';
            $this->addError('otpCode', 'Kode OTP tidak valid atau sudah kedaluwarsa.');

            return;
        }

        $mode = $this->paymentMode;
        $this->resetOtpState();
        $core = app(CoreGateway::class);

        try {
            if ($mode === 'payoff') {
                $result = $core->payoffCustomerLoan(auth()->id(), $this->loanId, $this->paymentIdempotencyKey);
            } else {
                $corePayload = ['amount' => (float) $this->paymentAmount];

                if ($this->selectedInstallmentIds !== []) {
                    $corePayload['installment_ids'] = array_values($this->selectedInstallmentIds);
                }

                $result = $core->payCustomerLoan(auth()->id(), $this->loanId, $corePayload, $this->paymentIdempotencyKey);
            }
        } catch (CoreGatewayException $exception) {
            $message = $this->coreMessage($exception, 'Pembayaran gagal diproses. Silakan coba lagi.');
            $this->paymentError = $message;

            if ($exception->status < 500) {
                $this->paymentIdempotencyKey = (string) Str::uuid();
            }

            $this->dispatch('toast', type: 'error', description: $message);

            return;
        } catch (ConnectionException) {
            $message = 'Core banking tidak dapat dihubungi. Silakan coba lagi nanti.';
            $this->paymentError = $message;
            $this->dispatch('toast', type: 'error', description: $message);

            return;
        }

        $this->lastPayment = $result;
        $this->closePaymentModal();
        $this->refreshData();
        $this->dispatch('toast', type: 'success', description: $mode === 'payoff'
            ? 'Pelunasan berhasil diproses.'
            : 'Pembayaran angsuran berhasil diproses.');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function validatePaymentContext(bool $withOtp = false): ?array
    {
        $rules = [];

        if ($withOtp) {
            $rules['otpCode'] = ['required', 'digits:6'];
        }

        if ($this->paymentMode === 'payment') {
            $rules['paymentAmount'] = ['required', 'numeric', 'gt:0'];
            $rules['installmentCount'] = ['required', 'integer', 'min:1', 'max:'.max(1, count($this->payableInstallments()))];
        }

        if ($rules !== []) {
            $this->validate($rules, [
                'paymentAmount.required' => 'Nominal pembayaran wajib diisi.',
                'paymentAmount.numeric' => 'Nominal pembayaran harus berupa angka.',
                'paymentAmount.gt' => 'Nominal pembayaran harus lebih dari nol.',
                'installmentCount.required' => 'Jumlah angsuran wajib dipilih.',
                'installmentCount.integer' => 'Jumlah angsuran tidak valid.',
                'installmentCount.min' => 'Pilih minimal satu angsuran.',
                'installmentCount.max' => 'Jumlah angsuran melebihi tagihan yang belum lunas.',
                'otpCode.required' => 'Kode OTP wajib diisi. Minta kode OTP terlebih dahulu.',
                'otpCode.digits' => 'Kode OTP harus 6 digit.',
            ]);
        }

        if ($this->paymentMode === 'payment') {
            $amountValue = (float) $this->paymentAmount;

            if (! $this->meetsMinimumPayment($amountValue)) {
                $this->addError('paymentAmount', 'Minimal pembayaran angsuran adalah Rp 100.000, kecuali pelunasan penuh tagihan di bawah Rp 100.000.');

                return null;
            }

            $this->selectedInstallmentIds = array_map(
                fn (array $installment): int => (int) $installment['id'],
                array_slice($this->payableInstallments(), 0, $this->installmentCount),
            );

            if ($this->selectedInstallmentIds === []) {
                $this->addError('installmentCount', 'Pilih minimal satu angsuran.');

                return null;
            }

            $payload = [
                'mode' => 'payment',
                'loan_id' => $this->loanId,
                'amount' => (float) $this->paymentAmount,
                'installment_ids' => array_values($this->selectedInstallmentIds),
            ];

            return $payload;
        }

        return [
            'mode' => 'payoff',
            'loan_id' => $this->loanId,
        ];
    }

    private function resetOtpState(): void
    {
        $this->otpChallengeId = '';
        $this->otpCode = '';
        $this->otpMaskedEmail = '';
        $this->otpExpiresAt = '';
        $this->resetValidation('otpCode');
    }

    public function selectedLoan(): ?array
    {
        $loan = collect($this->loans)->firstWhere('id', $this->loanId);

        return is_array($loan) ? $loan : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function payableInstallments(): array
    {
        $payable = array_values(array_filter(
            $this->installments,
            fn (array $installment): bool => $this->canPayInstallment($installment),
        ));

        usort($payable, fn (array $a, array $b): int => ((int) ($a['number'] ?? 0)) <=> ((int) ($b['number'] ?? 0)));

        return $payable;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function selectedInstallments(): array
    {
        $payable = $this->payableInstallments();
        $count = max(1, min((int) $this->installmentCount, count($payable)));

        return array_slice($payable, 0, $count);
    }

    public function selectedInstallmentOutstanding(): float
    {
        return round(array_sum(array_map(
            fn (array $installment): float => (float) ($installment['total_outstanding'] ?? $installment['remaining_amount'] ?? $installment['amount'] ?? 0),
            $this->selectedInstallments(),
        )), 2);
    }

    public function meetsMinimumPayment(float $amount): bool
    {
        if ($amount + 0.001 >= 100000) {
            return true;
        }

        $total = $this->selectedInstallmentOutstanding();

        return $total > 0 && $total < 100000 && $amount + 0.001 >= $total;
    }

    public function overdueDays(array $installment): int
    {
        if (! $this->canPayInstallment($installment)) {
            return 0;
        }

        if (array_key_exists('days_past_due', $installment)) {
            return max(0, (int) $installment['days_past_due']);
        }

        $dueDate = $installment['due_date'] ?? null;

        if (! is_string($dueDate) || trim($dueDate) === '') {
            return 0;
        }

        try {
            $due = \Illuminate\Support\Carbon::parse($dueDate)->startOfDay();

            return $due->lt(today()) ? (int) $due->diffInDays(today()) : 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    private function applyInstallmentSelection(): void
    {
        $this->selectedInstallmentIds = array_map(
            fn (array $installment): int => (int) $installment['id'],
            $this->selectedInstallments(),
        );
        $this->paymentAmount = (string) round($this->selectedInstallmentOutstanding(), 2);
    }

    public function accountBalance(): float
    {
        return (float) ($this->account['balance'] ?? 0);
    }

    public function hasAccount(): bool
    {
        return $this->account !== [];
    }

    private function preparePaymentModal(): void
    {
        $this->showPaymentModal = true;
        $this->resetOtpState();
        $this->paymentError = '';
        $this->paymentIdempotencyKey = (string) Str::uuid();
        $this->resetValidation();
        $this->loadAccount();
    }

    private function loadAccount(): void
    {
        try {
            $this->account = app(CoreGateway::class)->getCustomerAccount(auth()->id());
        } catch (CoreGatewayException|ConnectionException) {
            $this->account = [];
        }
    }

    private function loadInstallments(): void
    {
        $this->installments = $this->loanId > 0
            ? app(CoreGateway::class)->getCustomerLoanInstallments(auth()->id(), $this->loanId)
            : [];
    }

    private function refreshData(): void
    {
        try {
            $core = app(CoreGateway::class);
            $this->loans = $core->getCustomerLoans(auth()->id());
            $this->loadInstallments();
        } catch (CoreGatewayException|ConnectionException) {
        }
    }

    public function canPayInstallment(array $installment): bool
    {
        return in_array($installment['status'] ?? '', ['Belum Lunas', 'Sebagian'], true);
    }

    private function coreMessage(CoreGatewayException $exception, string $fallback): string
    {
        $message = data_get($exception->payload, 'message');

        return is_string($message) && trim($message) !== '' ? trim($message) : $fallback;
    }
}; ?>

@php
    $selectedLoan = $this->selectedLoan();
    $payableInstallments = $this->payableInstallments();
    $payableCount = count($payableInstallments);
    $selectedInstallments = $this->selectedInstallments();
    $selectedCount = count($selectedInstallments);
    $firstSelected = $selectedInstallments[0] ?? null;
    $lastSelected = $selectedInstallments[$selectedCount - 1] ?? null;
    $selectedRangeLabel = $selectedCount <= 1
        ? __('Angsuran ke-:number', ['number' => $firstSelected['number'] ?? '-'])
        : __('Angsuran ke-:from sampai ke-:to', ['from' => $firstSelected['number'] ?? '-', 'to' => $lastSelected['number'] ?? '-']);
    $selectedOverdueDays = $selectedCount > 0
        ? max(array_map(fn (array $installment): int => $this->overdueDays($installment), $selectedInstallments))
        : 0;
    $selectedPenaltyTotal = array_sum(array_map(
        fn (array $installment): float => (float) ($installment['penalty_outstanding'] ?? 0),
        $selectedInstallments,
    ));
    $paidCount = count(array_filter($installments, fn (array $installment): bool => ($installment['status'] ?? '') === 'Lunas'));
    $remainingCount = count($installments) - $paidCount;
    $totalAmount = array_sum(array_map(fn (array $installment): float => (float) ($installment['amount'] ?? 0), $installments));
    $installmentOutstanding = $this->selectedInstallmentOutstanding();
    $amountValue = (float) $paymentAmount;
    $belowMinimum = $paymentMode === 'payment' && $amountValue > 0 && ! $this->meetsMinimumPayment($amountValue);
    $isPartial = $paymentMode === 'payment' && $amountValue > 0 && $amountValue + 0.01 < $installmentOutstanding;
    $isOverpayment = $paymentMode === 'payment' && $amountValue > $installmentOutstanding + 0.01;
    $payoffTotal = (float) ($payoffQuote['total'] ?? 0);
    $insufficientBalance = $paymentMode === 'payoff' && $this->hasAccount() && $this->accountBalance() + 0.01 < $payoffTotal;
@endphp

<section class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="portal-label">{{ __('Jadwal Pembayaran') }}</p>
            <h1 class="portal-section-title mt-1">{{ __('Jadwal Angsuran') }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">{{ __('Pantau jatuh tempo dan lakukan pembayaran angsuran.') }}</p>
        </div>

        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-end">
            @if (($selectedLoan['status'] ?? '') === 'Aktif')
                <x-ui.button variant="outline" wire:click="openPayoffModal">
                    <x-lucide-badge-check class="size-4" />
                    {{ __('Lunasi Pinjaman') }}
                </x-ui.button>
            @endif

            @if ($loans !== [])
                <div class="w-full sm:w-80">
                    <x-ui.field>
                        <x-ui.field-label for="loan_id">{{ __('Pilih Pinjaman') }}</x-ui.field-label>
                        <x-ui.select native id="loan_id" wire:model.live="loanId">
                            @foreach ($loans as $loan)
                                <option value="{{ $loan['id'] }}">
                                    {{ $loan['product'] ?? __('Pinjaman #:id', ['id' => $loan['id']]) }} · Rp {{ number_format((float) ($loan['amount'] ?? 0)) }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>
                </div>
            @endif
        </div>
    </div>

    @if ($lastPayment !== [])
        <x-ui.alert tone="success">
            <x-lucide-circle-check class="size-4" />
            <x-ui.alert-description>
                <p class="font-bold">{{ __('Pembayaran berhasil dicatat') }}</p>
                <p class="mt-1">
                    {{ __('Referensi :reference · Nominal Rp :amount', [
                        'reference' => $lastPayment['reference'] ?? '-',
                        'amount' => number_format((float) ($lastPayment['amount'] ?? 0), 2, ',', '.'),
                    ]) }}
                </p>
                @if (! empty($lastPayment['installment_numbers']))
                    <p class="mt-1">
                        {{ __('Angsuran dibayar: ke-:numbers', [
                            'numbers' => implode(', ', $lastPayment['installment_numbers']),
                        ]) }}
                    </p>
                @endif
                @if (filled($lastPayment['reference'] ?? null))
                    <a
                        href="{{ route('customer.payments.receipt', ['ref' => $lastPayment['reference']]) }}"
                        class="mt-2 inline-flex font-bold underline underline-offset-4"
                        wire:navigate
                    >
                        {{ __('Lihat bukti pembayaran') }}
                    </a>
                @endif
            </x-ui.alert-description>
        </x-ui.alert>
    @endif

    @if ($installments !== [])
        <div class="portal-hero p-5 sm:p-7">
            <span aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 size-56 rounded-full border-[26px] border-white/5"></span>
            <div class="relative flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-white/65">{{ __('Total tagihan angsuran') }}</p>
                    <p class="mt-1.5 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                        Rp {{ number_format($totalAmount) }}
                    </p>
                    <p class="mt-1 text-xs text-white/60">{{ $selectedLoan['product'] ?? '-' }}</p>
                </div>
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full border-[1.5px] border-foreground bg-brand-lime text-foreground shadow-sm">
                    <x-lucide-calendar-days class="size-5" />
                </span>
            </div>

            <div class="relative mt-5 flex flex-wrap gap-2">
                <span class="inline-flex items-center rounded-full border border-foreground bg-brand-lime px-3 py-1 text-xs font-bold text-foreground">
                    {{ __(':count lunas', ['count' => $paidCount]) }}
                </span>
                <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-bold text-white">
                    {{ __(':count belum lunas', ['count' => $remainingCount]) }}
                </span>
                <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-bold text-white">
                    {{ __(':count angsuran', ['count' => count($installments)]) }}
                </span>
            </div>
        </div>
    @endif

    <x-ui.card class="overflow-hidden">
        @forelse ($installments as $installment)
            @php
                $paid = ($installment['status'] ?? '') === 'Lunas';
                $outstanding = (float) ($installment['total_outstanding'] ?? $installment['remaining_amount'] ?? $installment['amount'] ?? 0);
                $showOutstanding = ! $paid && $outstanding > 0 && abs($outstanding - (float) ($installment['amount'] ?? 0)) > 0.01;
                $overdueDays = ! $paid ? $this->overdueDays($installment) : 0;
                $penaltyOutstanding = (float) ($installment['penalty_outstanding'] ?? 0);
                $canPay = $this->canPayInstallment($installment) && isset($installment['id']);
            @endphp
            <div wire:key="installment-{{ $installment['id'] ?? $installment['number'] }}" class="flex items-center gap-3 border-b border-border px-4 py-4 last:border-0 sm:px-5">
                <span @class([
                    'flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground text-sm font-extrabold',
                    'bg-brand-lime text-foreground' => $paid,
                    'bg-muted text-foreground' => ! $paid,
                ])>
                    {{ $installment['number'] }}
                </span>

                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold">{{ __('Angsuran ke-:number', ['number' => $installment['number']]) }}</p>
                    <p class="mt-0.5 text-xs font-medium text-muted-foreground">
                        {{ $paid ? __('Status pembayaran tercatat') : __('Jatuh tempo') }} · {{ $installment['due_date'] }}
                    </p>
                    @if ($overdueDays > 0)
                        <p class="mt-0.5 text-xs font-bold text-destructive">{{ __('Terlambat :days hari', ['days' => $overdueDays]) }}</p>
                    @endif
                    @if (! $paid && $penaltyOutstanding > 0)
                        <p class="mt-0.5 text-xs font-semibold text-destructive">{{ __('Denda Rp :amount', ['amount' => number_format($penaltyOutstanding, 2, ',', '.')]) }}</p>
                    @endif
                    @if ($showOutstanding)
                        <p class="mt-0.5 text-xs font-semibold text-foreground">{{ __('Sisa tagihan Rp :amount', ['amount' => number_format($outstanding, 2, ',', '.')]) }}</p>
                    @endif
                </div>

                <div class="flex shrink-0 flex-col items-end gap-1.5">
                    <p class="text-sm font-extrabold tracking-tight">Rp {{ number_format((float) $installment['amount']) }}</p>
                    <x-ui.badge :tone="$paid ? 'success' : 'warning'" size="sm">
                        {{ $installment['status'] }}
                    </x-ui.badge>
                    @if ($canPay)
                        <x-ui.button variant="outline" size="xs" wire:click="openPaymentModal({{ $installment['id'] }})">
                            <x-lucide-wallet class="size-3.5" />
                            {{ __('Bayar') }}
                        </x-ui.button>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-5 sm:p-6">
                <x-ui.empty>
                    <x-ui.empty-header>
                        <x-ui.empty-title>{{ __('Belum ada jadwal angsuran') }}</x-ui.empty-title>
                        <x-ui.empty-description>{{ __('Jadwal akan muncul setelah pinjaman Anda disetujui.') }}</x-ui.empty-description>
                    </x-ui.empty-header>
                </x-ui.empty>
            </div>
        @endforelse
    </x-ui.card>

    @if ($showPaymentModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.closePaymentModal()"
            class="fixed inset-0 z-[150] flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="payment-dialog-title"
            wire:key="payment-dialog"
        >
            <div class="absolute inset-0 bg-foreground/60 backdrop-blur-sm" wire:click="closePaymentModal" aria-hidden="true"></div>

            <x-ui.card class="relative max-h-[90vh] w-full max-w-md overflow-y-auto p-6 shadow-xl">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span @class([
                            'flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground text-foreground',
                            'bg-brand-lime' => $paymentMode === 'payment',
                            'bg-brand-pink' => $paymentMode === 'payoff',
                        ])>
                            <x-lucide-lock class="size-5" />
                        </span>
                        <div>
                            <h2 id="payment-dialog-title" class="text-lg font-extrabold">
                                {{ $paymentMode === 'payoff' ? __('Lunasi Pinjaman') : __('Bayar Angsuran') }}
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                @if ($paymentMode === 'payoff')
                                    {{ __('Konfirmasi pelunasan seluruh kewajiban pinjaman.') }}
                                @else
                                    {{ $selectedRangeLabel }} · {{ __(':count angsuran dipilih', ['count' => $selectedCount]) }}
                                @endif
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="closePaymentModal"
                        aria-label="{{ __('Tutup') }}"
                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-full border-[1.5px] border-transparent text-muted-foreground transition-colors outline-none hover:border-foreground hover:bg-muted hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <x-lucide-x class="size-4" />
                    </button>
                </div>

                @if ($paymentError !== '')
                    <x-ui.alert tone="danger" class="mt-4">
                        <x-lucide-circle-alert class="size-4" />
                        <x-ui.alert-description>{{ $paymentError }}</x-ui.alert-description>
                    </x-ui.alert>
                @endif

                @if ($this->hasAccount())
                    <div class="mt-4 flex items-center justify-between gap-3 rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                        <div>
                            <p class="portal-label">{{ __('Saldo rekening') }}</p>
                            <p class="mt-1 font-mono text-xs font-semibold text-muted-foreground">{{ $account['account_number'] ?? '-' }}</p>
                        </div>
                        <p class="text-base font-extrabold tracking-tight">Rp {{ number_format($this->accountBalance(), 2, ',', '.') }}</p>
                    </div>
                @endif

                <form wire:submit="submitPayment" class="mt-4 space-y-4">
                    @if ($paymentMode === 'payoff')
                        <dl class="space-y-2 rounded-2xl border-[1.5px] border-foreground/15 bg-muted/50 p-4 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-muted-foreground">{{ __('Sisa pokok') }}</dt>
                                <dd class="font-bold">Rp {{ number_format((float) ($payoffQuote['principal'] ?? 0), 2, ',', '.') }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-muted-foreground">{{ __('Bunga berjalan') }}</dt>
                                <dd class="font-bold">Rp {{ number_format((float) ($payoffQuote['accrued_interest'] ?? 0), 2, ',', '.') }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-muted-foreground">{{ __('Denda') }}</dt>
                                <dd class="font-bold">Rp {{ number_format((float) ($payoffQuote['penalty'] ?? 0), 2, ',', '.') }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 border-t-[1.5px] border-dashed border-border pt-3">
                                <dt class="font-bold">{{ __('Total pelunasan') }}</dt>
                                <dd class="text-lg font-extrabold tracking-tight">Rp {{ number_format($payoffTotal, 2, ',', '.') }}</dd>
                            </div>
                        </dl>

                        @if ($insufficientBalance)
                            <x-ui.alert tone="warning">
                                <x-lucide-triangle-alert class="size-4" />
                                <x-ui.alert-description>
                                    {{ __('Saldo rekening belum mencukupi untuk pelunasan ini.') }}
                                </x-ui.alert-description>
                            </x-ui.alert>
                        @endif
                    @else
                        <x-ui.field>
                            <x-ui.field-label for="installment_count">{{ __('Bayar berapa angsuran?') }}</x-ui.field-label>
                            <x-ui.select native id="installment_count" wire:model.live="installmentCount">
                                @for ($i = 1; $i <= $payableCount; $i++)
                                    <option value="{{ $i }}">{{ __(':count angsuran', ['count' => $i]) }}</option>
                                @endfor
                            </x-ui.select>
                            <x-ui.field-error :messages="$errors->get('installmentCount')" />
                            <x-ui.field-description>
                                {{ __('Pembayaran selalu dimulai dari angsuran tertua. :label dipilih dengan total Rp :amount.', ['label' => $selectedRangeLabel, 'amount' => number_format($installmentOutstanding, 2, ',', '.')]) }}
                            </x-ui.field-description>
                        </x-ui.field>

                        @if ($selectedOverdueDays > 0)
                            <x-ui.alert tone="warning">
                                <x-lucide-triangle-alert class="size-4" />
                                <x-ui.alert-description>
                                    {{ __('Terdapat tunggakan hingga :days hari. Pembayaran dialokasikan ke denda, bunga, lalu pokok dari angsuran tertua.', ['days' => $selectedOverdueDays]) }}
                                    @if ($selectedPenaltyTotal > 0)
                                        {{ __('Total denda terpilih Rp :amount.', ['amount' => number_format($selectedPenaltyTotal, 2, ',', '.')]) }}
                                    @endif
                                </x-ui.alert-description>
                            </x-ui.alert>
                        @endif

                        <x-ui.field>
                            <div class="flex items-center justify-between gap-2">
                                <x-ui.field-label for="payment_amount">{{ __('Nominal Pembayaran') }}</x-ui.field-label>
                                <button
                                    type="button"
                                    wire:click="fillFullInstallmentAmount"
                                    class="text-xs font-bold underline underline-offset-4"
                                >
                                    {{ __('Isi tagihan penuh') }}
                                </button>
                            </div>
                            <x-ui.input
                                id="payment_amount"
                                wire:model.live.debounce.400ms="paymentAmount"
                                type="number"
                                min="0.01"
                                step="0.01"
                                inputmode="decimal"
                                required
                                placeholder="0"
                                class="[appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                            >
                                <x-slot:leading><span class="text-xs font-bold">Rp</span></x-slot:leading>
                            </x-ui.input>
                            <x-ui.field-error :messages="$errors->get('paymentAmount')" />
                            <x-ui.field-description>
                                {{ __('Minimal Rp 100.000, kecuali pelunasan penuh tagihan di bawah Rp 100.000. Tagihan penuh :label Rp :amount. Anda dapat mengubah nominal untuk pembayaran sebagian atau lebih besar untuk pembayaran di muka.', ['label' => $selectedRangeLabel, 'amount' => number_format($installmentOutstanding, 2, ',', '.')]) }}
                            </x-ui.field-description>
                        </x-ui.field>

                        @if ($belowMinimum)
                            <p role="status" class="rounded-2xl border-[1.5px] border-dashed border-destructive/40 bg-destructive/10 px-4 py-3 text-xs font-semibold text-destructive">
                                {{ __('Minimal pembayaran angsuran Rp 100.000, kecuali pelunasan penuh tagihan di bawah Rp 100.000.') }}
                            </p>
                        @elseif ($isPartial)
                            <p role="status" class="rounded-2xl border-[1.5px] border-dashed border-foreground/25 bg-muted/50 px-4 py-3 text-xs font-medium text-muted-foreground">
                                {{ __('Pembayaran sebagian akan dialokasikan ke denda, bunga, lalu pokok sesuai urutan angsuran.') }}
                            </p>
                        @elseif ($isOverpayment)
                            <p role="status" class="rounded-2xl border-[1.5px] border-foreground bg-brand-lime px-4 py-3 text-xs font-semibold text-foreground">
                                {{ __('Kelebihan pembayaran akan dicatat sebagai saldo di muka pinjaman.') }}
                            </p>
                        @endif
                    @endif

                    <x-ui.field>
                        <x-ui.field-label for="payment_otp_code">{{ __('Kode OTP') }}</x-ui.field-label>
                        @if ($otpChallengeId === '')
                            <x-ui.button
                                type="button"
                                variant="outline"
                                class="w-full"
                                wire:click="requestPaymentOtp"
                                wire:loading.attr="disabled"
                                wire:target="requestPaymentOtp"
                            >
                                <x-lucide-mail class="size-4" />
                                {{ __('Kirim kode OTP ke email') }}
                            </x-ui.button>
                            <x-ui.field-description>
                                {{ __('Kode OTP 6 digit akan dikirim ke email terdaftar untuk mengonfirmasi transaksi ini.') }}
                            </x-ui.field-description>
                        @else
                            <p class="text-xs font-medium text-muted-foreground">
                                {{ __('Kode OTP telah dikirim ke :email.', ['email' => $otpMaskedEmail]) }}
                            </p>
                            <x-ui.input
                                id="payment_otp_code"
                                wire:model="otpCode"
                                type="text"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                maxlength="6"
                                required
                                placeholder="••••••"
                                class="text-center text-lg font-extrabold tracking-[0.4em]"
                                :aria-invalid="$errors->has('otpCode') ? 'true' : null"
                            />
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-medium text-muted-foreground">
                                    {{ __('Kode berlaku sampai :time.', ['time' => \Illuminate\Support\Carbon::parse($otpExpiresAt)->format('H:i')]) }}
                                </p>
                                <button
                                    type="button"
                                    wire:click="requestPaymentOtp"
                                    wire:loading.attr="disabled"
                                    wire:target="requestPaymentOtp"
                                    class="text-xs font-bold underline underline-offset-4"
                                >
                                    {{ __('Kirim ulang kode') }}
                                </button>
                            </div>
                        @endif
                        <x-ui.field-error :messages="$errors->get('otpCode')" />
                        <x-ui.field-description>{{ __('Jangan bagikan kode OTP kepada siapa pun, termasuk petugas BIS.') }}</x-ui.field-description>
                    </x-ui.field>

                    <div class="flex gap-2">
                        <x-ui.button type="button" variant="ghost" class="flex-1" wire:click="closePaymentModal">
                            {{ __('Batal') }}
                        </x-ui.button>
                        <x-ui.button
                            type="submit"
                            class="flex-1"
                            :disabled="$otpChallengeId === ''"
                            wire:loading.attr="disabled"
                            wire:target="submitPayment"
                        >
                            {{ $paymentMode === 'payoff' ? __('Lunasi Sekarang') : __('Bayar Sekarang') }}
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    @endif
</section>
