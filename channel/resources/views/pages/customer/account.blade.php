<?php

use App\Contracts\CoreGateway;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Rekening Nasabah')] class extends Component
{
    public array $account = [];

    public function mount(): void
    {
        $this->account = app(CoreGateway::class)->getCustomerAccount(auth()->id());
    }
}; ?>

@php
    $mutations = $account['mutations'] ?? [];
    $balance = (float) ($account['balance'] ?? 0);
@endphp

<section class="space-y-6">
    <div>
        <p class="portal-label">{{ __('Rekening Nasabah') }}</p>
        <h1 class="portal-section-title mt-1">{{ __('Rekening & Mutasi') }}</h1>
        <p class="mt-1 text-sm text-muted-foreground">
            {{ __('Saldo dan riwayat transaksi rekening yang tercatat atas nama Anda.') }}
        </p>
    </div>

    <div class="portal-hero p-5 sm:p-7">
        <span aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 size-56 rounded-full border-[26px] border-white/5"></span>
        <span aria-hidden="true" class="pointer-events-none absolute right-24 top-16 size-12 rounded-full bg-brand-lime/15"></span>

        <div class="relative flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-white/70">{{ __('Saldo rekening') }}</p>
                <p class="mt-1.5 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Rp {{ number_format($balance, 2, ',', '.') }}
                </p>
                <p class="mt-2 font-mono text-sm font-semibold text-white/80">
                    {{ $account['bank_name'] ?? 'Bank Mitra' }} · {{ $account['account_number'] ?? '-' }}
                </p>
                <p class="mt-1 text-xs text-white/65">{{ $account['account_holder_name'] ?? auth()->user()->name }}</p>
            </div>
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full border-[1.5px] border-foreground bg-brand-lime text-foreground shadow-sm">
                <x-lucide-landmark class="size-5" />
            </span>
        </div>

        <div class="relative mt-5">
            <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-white">
                {{ __(':count mutasi', ['count' => count($mutations)]) }}
            </span>
        </div>
    </div>

    <x-ui.card class="overflow-hidden">
        @forelse ($mutations as $mutation)
            @php
                $isIncoming = ($mutation['direction'] ?? '') === 'in';
                $type = (string) ($mutation['type'] ?? '');
                $tone = match ($type) {
                    'disbursement', 'reversal' => 'success',
                    'topup' => 'info',
                    default => 'warning',
                };
                $icon = match ($type) {
                    'disbursement' => 'arrow-down-to-line',
                    'payment' => 'arrow-up-from-line',
                    'reversal' => 'rotate-ccw',
                    'topup' => 'plus',
                    default => 'arrow-left-right',
                };
                $transferredAt = $mutation['transferred_at'] ?? null;
                $formattedTime = $transferredAt
                    ? \Illuminate\Support\Carbon::parse($transferredAt)->format('d M Y H:i')
                    : '-';
            @endphp
            <div wire:key="mutation-{{ $mutation['id'] ?? $loop->index }}" class="flex items-start gap-3 border-b border-border px-4 py-4 last:border-0 sm:px-5">
                <span @class([
                    'flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground',
                    'bg-brand-lime text-foreground' => $isIncoming,
                    'bg-brand-sky text-foreground' => ! $isIncoming,
                ])>
                    <x-dynamic-component :component="'lucide-'.$icon" class="size-5" />
                </span>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold">{{ $mutation['type_label'] ?? $type }}</p>
                    <p class="mt-0.5 truncate text-xs font-medium text-muted-foreground">{{ $mutation['description'] ?? '-' }}</p>
                    <p class="mt-0.5 truncate font-mono text-[11px] text-muted-foreground">{{ $mutation['reference'] ?? '-' }}</p>
                </div>

                <div class="flex shrink-0 flex-col items-end gap-1">
                    <p @class([
                        'text-sm font-extrabold tracking-tight',
                        'text-success' => $isIncoming,
                        'text-foreground' => ! $isIncoming,
                    ])>
                        {{ $isIncoming ? '+' : '-' }} Rp {{ number_format((float) ($mutation['amount'] ?? 0), 2, ',', '.') }}
                    </p>
                    <x-ui.badge :tone="$tone" size="sm">{{ $mutation['direction_label'] ?? '-' }}</x-ui.badge>
                    <p class="text-[11px] text-muted-foreground">{{ $formattedTime }}</p>
                </div>
            </div>
        @empty
            <div class="p-5 sm:p-6">
                <x-ui.empty>
                    <x-ui.empty-header>
                        <x-ui.empty-title>{{ __('Belum ada mutasi rekening') }}</x-ui.empty-title>
                        <x-ui.empty-description>{{ __('Transaksi pencairan dan pembayaran angsuran akan tampil di sini.') }}</x-ui.empty-description>
                    </x-ui.empty-header>
                </x-ui.empty>
            </div>
        @endforelse
    </x-ui.card>
</section>
