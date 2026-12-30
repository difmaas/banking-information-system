<?php

use App\Contracts\CoreGateway;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pinjaman')] class extends Component
{
    public array $loans = [];

    public array $products = [];

    public function mount(): void
    {
        $core = app(CoreGateway::class);
        $this->loans = $core->getCustomerLoans(auth()->id());
        $this->products = $core->getLoanProducts();
    }

    public function totalOutstanding(): float
    {
        return array_sum(array_map(
            fn (array $loan): float => (float) ($loan['outstanding'] ?? 0),
            $this->loans,
        ));
    }
}; ?>

@php
    $activeLoans = array_filter($loans, fn (array $loan): bool => ($loan['status'] ?? '') === 'Aktif');
    $pendingLoans = array_filter($loans, fn (array $loan): bool => str_contains(strtolower((string) ($loan['status'] ?? '')), 'diajukan'));
@endphp

<section class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="portal-label">{{ __('Kredit Nasabah') }}</p>
            <h1 class="portal-section-title mt-1">{{ __('Pinjaman Saya') }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">{{ __('Status pengajuan dan kewajiban pinjaman Anda.') }}</p>
        </div>

        <x-ui.button href="{{ route('customer.loans.create') }}" wire:navigate>
            <x-lucide-plus class="size-4" />
            {{ __('Ajukan Kredit') }}
        </x-ui.button>
    </div>

    <div class="portal-hero p-5 sm:p-7">
        <span aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 size-56 rounded-full border-[26px] border-white/5"></span>
        <div class="relative flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-white/65">{{ __('Total sisa pokok') }}</p>
                <p class="mt-1.5 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Rp {{ number_format($this->totalOutstanding()) }}
                </p>
            </div>
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full border-[1.5px] border-foreground bg-brand-lime text-foreground shadow-sm">
                <x-lucide-wallet class="size-5" />
            </span>
        </div>

        <div class="relative mt-5 flex flex-wrap gap-2">
            <span class="inline-flex items-center rounded-full border border-foreground bg-brand-lime px-3 py-1 text-xs font-bold text-foreground">
                {{ __(':count aktif', ['count' => count($activeLoans)]) }}
            </span>
            @if (count($pendingLoans) > 0)
                <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-bold text-white">
                    {{ __(':count diajukan', ['count' => count($pendingLoans)]) }}
                </span>
            @endif
            <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-bold text-white">
                {{ __(':count total', ['count' => count($loans)]) }}
            </span>
        </div>
    </div>

    <div class="space-y-4">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold tracking-tight">{{ __('Daftar Pinjaman') }}</h2>
                <p class="mt-0.5 text-xs font-medium text-muted-foreground">{{ __('Semua pengajuan dan pinjaman yang tercatat.') }}</p>
            </div>
        </div>

        @forelse ($loans as $loan)
            @php
                $tone = match ($loan['status'] ?? '') { 'Aktif' => 'success', 'Lunas' => 'info', 'Ditolak' => 'danger', default => 'warning' };
                $progress = ((float) ($loan['amount'] ?? 0)) > 0
                    ? max(0, min(100, ((float) ($loan['outstanding'] ?? 0) / (float) $loan['amount']) * 100))
                    : 0;
            @endphp

            <x-ui.card class="p-4 sm:p-5">
                <div class="flex items-start gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-lime text-foreground">
                        <x-lucide-wallet class="size-5" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-base font-extrabold">{{ $loan['product'] }}</p>
                                <p class="mt-0.5 text-xs font-medium text-muted-foreground">
                                    {{ __('Tenor :tenor bulan', ['tenor' => $loan['tenor_months']]) }} · {{ __('Plafon') }} Rp {{ number_format((float) $loan['amount']) }}
                                </p>
                            </div>
                            <x-ui.badge :tone="$tone" size="sm">{{ $loan['status'] }}</x-ui.badge>
                        </div>

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-xl border-[1.5px] border-foreground/15 bg-muted/60 px-3 py-2.5">
                                <p class="portal-label">{{ __('Sisa pokok') }}</p>
                                <p class="mt-1 text-lg font-extrabold tracking-tight">Rp {{ number_format((float) $loan['outstanding']) }}</p>
                            </div>
                            <div class="rounded-xl border-[1.5px] border-foreground/15 bg-muted/60 px-3 py-2.5">
                                <p class="portal-label">{{ __('Nominal pinjaman') }}</p>
                                <p class="mt-1 text-lg font-extrabold tracking-tight">Rp {{ number_format((float) $loan['amount']) }}</p>
                            </div>
                        </div>

                        <div class="mt-4 h-2 w-full overflow-hidden rounded-full border border-foreground/15 bg-muted">
                            <div class="h-full rounded-full bg-brand-lime" style="width: {{ $progress }}%"></div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs font-medium text-muted-foreground">{{ __(':percent% sisa pokok', ['percent' => number_format($progress, 0)]) }}</p>
                            <x-ui.button href="{{ route('customer.installments', ['loan' => $loan['id']]) }}" variant="outline" size="sm" wire:navigate>
                                <x-lucide-receipt-text class="size-4" />
                                {{ ($loan['status'] ?? '') === 'Aktif' ? __('Bayar Angsuran') : __('Angsuran') }}
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.card class="p-5 sm:p-6">
                <x-ui.empty>
                    <x-ui.empty-header>
                        <x-ui.empty-title>{{ __('Belum ada pinjaman') }}</x-ui.empty-title>
                        <x-ui.empty-description>{{ __('Ajukan kredit pertama Anda untuk memulai.') }}</x-ui.empty-description>
                    </x-ui.empty-header>
                    <x-ui.empty-content>
                        <x-ui.button href="{{ route('customer.loans.create') }}" size="sm" wire:navigate>
                            {{ __('Ajukan Kredit') }}
                        </x-ui.button>
                    </x-ui.empty-content>
                </x-ui.empty>
            </x-ui.card>
        @endforelse
    </div>

    <div class="space-y-4">
        <div>
            <h2 class="text-lg font-extrabold tracking-tight">{{ __('Produk Tersedia') }}</h2>
            <p class="mt-0.5 text-xs font-medium text-muted-foreground">{{ __('Pilih produk yang sesuai dengan kebutuhan Anda.') }}</p>
        </div>

        @if ($products !== [])
            @php($accents = ['bg-brand-lime text-foreground', 'bg-brand-pink text-foreground', 'bg-brand-sky text-foreground', 'bg-brand-blue text-white'])
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <x-ui.card class="flex flex-col p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-3">
                            <span @class([
                                'flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground',
                                $accents[$loop->index % count($accents)],
                            ])>
                                <x-lucide-wallet class="size-5" />
                            </span>
                            <span class="inline-flex shrink-0 items-center rounded-full border-[1.5px] border-foreground bg-card px-2.5 py-1 text-xs font-bold">
                                {{ __('Bunga :rate%', ['rate' => $product['interest_rate']]) }}
                            </span>
                        </div>
                        <h3 class="mt-4 text-base font-extrabold">{{ $product['name'] }}</h3>
                        <p class="mt-2 text-sm leading-6 text-muted-foreground">{{ $product['description'] }}</p>
                        <div class="mt-auto pt-6">
                            <x-ui.button href="{{ route('customer.loans.create') }}" variant="outline" size="sm" class="w-full" wire:navigate>
                                {{ __('Ajukan Produk Ini') }}
                            </x-ui.button>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        @else
            <x-ui.card>
                <p class="p-6 text-sm text-muted-foreground">{{ __('Belum ada produk pinjaman yang tersedia.') }}</p>
            </x-ui.card>
        @endif
    </div>
</section>
