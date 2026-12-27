<?php

use App\Contracts\CoreGateway;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Angsuran')] class extends Component
{
    public array $loans = [];

    public array $installments = [];

    public int $loanId = 0;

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
        $this->loadInstallments();
    }

    private function loadInstallments(): void
    {
        $this->installments = $this->loanId > 0
            ? app(CoreGateway::class)->getCustomerLoanInstallments(auth()->id(), $this->loanId)
            : [];
    }
}; ?>

@php
    $selectedLoan = collect($loans)->firstWhere('id', $this->loanId);
    $paidCount = count(array_filter($installments, fn (array $installment): bool => ($installment['status'] ?? '') === 'Lunas'));
    $remainingCount = count($installments) - $paidCount;
    $totalAmount = array_sum(array_map(fn (array $installment): float => (float) ($installment['amount'] ?? 0), $installments));
@endphp

<section class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="portal-label">{{ __('Jadwal Pembayaran') }}</p>
            <h1 class="portal-section-title mt-1">{{ __('Jadwal Angsuran') }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">{{ __('Pantau jatuh tempo dan status pembayaran angsuran.') }}</p>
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
            @php($paid = ($installment['status'] ?? '') === 'Lunas')
            <div class="flex items-center gap-3 border-b border-border px-4 py-4 last:border-0 sm:px-5">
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
                </div>

                <div class="flex shrink-0 flex-col items-end gap-1.5">
                    <p class="text-sm font-extrabold tracking-tight">Rp {{ number_format((float) $installment['amount']) }}</p>
                    <x-ui.badge :tone="$paid ? 'success' : 'warning'" size="sm">
                        {{ $installment['status'] }}
                    </x-ui.badge>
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
</section>
