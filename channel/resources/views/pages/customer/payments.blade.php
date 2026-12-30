<?php

use App\Contracts\CoreGateway;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pembayaran')] class extends Component
{
    public array $loans = [];

    public array $payments = [];

    public int $loanId = 0;

    public function mount(): void
    {
        $core = app(CoreGateway::class);
        $this->loans = $core->getCustomerLoans(auth()->id());
        $requested = request()->query('loan');

        $this->loanId = $requested !== null
            ? (int) $requested
            : (int) ($this->loans[0]['id'] ?? 0);

        $this->loadPayments();
    }

    public function updatedLoanId(): void
    {
        $this->loadPayments();
    }

    private function loadPayments(): void
    {
        $this->payments = $this->loanId > 0
            ? app(CoreGateway::class)->getCustomerLoanPayments(auth()->id(), $this->loanId)
            : [];
    }
}; ?>

@php
    $selectedLoan = collect($loans)->firstWhere('id', $this->loanId);
    $totalPaid = array_sum(array_map(fn (array $payment): float => (float) ($payment['amount'] ?? 0), $payments));
@endphp

<section class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="portal-label">{{ __('Riwayat Transaksi') }}</p>
            <h1 class="portal-section-title mt-1">{{ __('Riwayat Pembayaran') }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">{{ __('Bukti pembayaran angsuran yang telah tercatat.') }}</p>
        </div>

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

    @if ($payments !== [])
        <div class="portal-hero p-5 sm:p-7">
            <span aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 size-56 rounded-full border-[26px] border-white/5"></span>
            <div class="relative flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-white/65">{{ __('Total pembayaran tercatat') }}</p>
                    <p class="mt-1.5 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                        Rp {{ number_format($totalPaid) }}
                    </p>
                    <p class="mt-1 text-xs text-white/60">{{ $selectedLoan['product'] ?? '-' }}</p>
                </div>
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full border-[1.5px] border-foreground bg-brand-lime text-foreground shadow-sm">
                    <x-lucide-receipt class="size-5" />
                </span>
            </div>
            <div class="relative mt-5">
                <span class="inline-flex items-center rounded-full border border-foreground bg-brand-lime px-3 py-1 text-xs font-bold text-foreground">
                    {{ __(':count pembayaran', ['count' => count($payments)]) }}
                </span>
            </div>
        </div>
    @endif

    <x-ui.card class="overflow-hidden">
        @forelse ($payments as $payment)
            @php
                $paymentNumbers = ! empty($payment['installment_numbers'])
                    ? $payment['installment_numbers']
                    : (isset($payment['installment_number']) ? [$payment['installment_number']] : []);
            @endphp
            <div class="flex items-center gap-3 border-b border-border px-4 py-4 last:border-0 sm:px-5">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-success/15 text-success">
                    <x-lucide-check class="size-5" />
                </span>

                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold">{{ $paymentNumbers === [] ? __('Pembayaran Pinjaman') : __('Angsuran ke-:numbers', ['numbers' => implode(', ', $paymentNumbers)]) }}</p>
                    <p class="mt-0.5 truncate font-mono text-xs font-medium text-muted-foreground">{{ $payment['reference'] }}</p>
                    <p class="mt-0.5 text-xs font-medium text-muted-foreground">{{ $payment['paid_at'] }}</p>
                </div>

                <div class="flex shrink-0 flex-col items-end gap-1.5">
                    <p class="text-sm font-extrabold tracking-tight text-success">Rp {{ number_format((float) $payment['amount']) }}</p>
                    <x-ui.button
                        variant="outline"
                        size="xs"
                        href="{{ route('customer.payments.receipt', ['ref' => $payment['reference']]) }}"
                        wire:navigate
                    >
                        {{ __('Lihat bukti') }}
                    </x-ui.button>
                </div>
            </div>
        @empty
            <div class="p-5 sm:p-6">
                <x-ui.empty>
                    <x-ui.empty-header>
                        <x-ui.empty-title>{{ __('Belum ada pembayaran') }}</x-ui.empty-title>
                        <x-ui.empty-description>{{ __('Pembayaran angsuran akan muncul di sini.') }}</x-ui.empty-description>
                    </x-ui.empty-header>
                </x-ui.empty>
            </div>
        @endforelse
    </x-ui.card>
</section>
