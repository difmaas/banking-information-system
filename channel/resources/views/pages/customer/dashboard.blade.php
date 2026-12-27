<?php

use App\Contracts\CoreGateway;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Beranda')] class extends Component
{
    public array $profile = [];

    public array $loans = [];

    public array $installments = [];

    public function mount(): void
    {
        $core = app(CoreGateway::class);
        $this->profile = $core->getCustomerProfile(auth()->id());
        $this->loans = $core->getCustomerLoans(auth()->id());
        $this->installments = [];

        foreach ($this->loans as $loan) {
            $loanId = (int) ($loan['id'] ?? 0);

            if ($loanId === 0) {
                continue;
            }

            foreach ($core->getCustomerLoanInstallments(auth()->id(), $loanId) as $installment) {
                if (($installment['status'] ?? '') === 'Lunas') {
                    continue;
                }

                $this->installments[] = array_merge($installment, [
                    'loan_id' => $loanId,
                    'product' => $loan['product'] ?? '-',
                ]);
            }
        }

        usort(
            $this->installments,
            fn (array $a, array $b): int => strcmp((string) ($a['due_date'] ?? ''), (string) ($b['due_date'] ?? '')),
        );
    }

    public function totalOutstanding(): float
    {
        return array_sum(array_map(
            fn (array $loan): float => (float) ($loan['outstanding'] ?? 0),
            $this->loans,
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function nextInstallment(): ?array
    {
        return collect($this->installments)
            ->first(fn (array $installment): bool => ($installment['status'] ?? '') !== 'Lunas');
    }
}; ?>

@php
    $next = $this->nextInstallment();
    $firstName = explode(' ', (string) ($profile['name'] ?? auth()->user()->name))[0];
    $collectibility = $profile['collectibility'] ?? '-';
    $tone = $collectibility === 'Lancar' ? 'success' : 'warning';
    $scheduleUrl = route('customer.installments', array_filter([
        'loan' => $next['loan_id'] ?? null,
    ]));
@endphp

<section class="space-y-7">
    <div class="flex items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold text-muted-foreground">{{ __('Selamat datang') }}</p>
            <h1 class="portal-section-title mt-1">{{ __('Halo, :name', ['name' => $firstName]) }}</h1>
            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                <span>{{ __('Kolektibilitas') }}</span>
                <x-ui.badge :tone="$tone" size="sm">{{ $collectibility }}</x-ui.badge>
            </div>
        </div>

        <a
            href="{{ route('customer.profile') }}"
            wire:navigate
            aria-label="{{ __('Buka profil') }}"
            class="flex size-12 shrink-0 items-center justify-center rounded-full border-[1.5px] border-foreground bg-brand-lime text-base font-extrabold text-foreground shadow-sm transition-transform hover:-translate-y-0.5 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
        >
            {{ strtoupper(mb_substr($firstName, 0, 1)) }}
        </a>
    </div>

    <div class="portal-hero p-5 sm:p-7">
        <span aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 size-56 rounded-full border-[26px] border-white/5"></span>
        <span aria-hidden="true" class="pointer-events-none absolute right-24 top-16 size-12 rounded-full bg-brand-lime/15"></span>

        <div class="relative flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-white/65">{{ __('Sisa pinjaman aktif') }}</p>
                <p class="mt-1.5 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Rp {{ number_format($this->totalOutstanding()) }}
                </p>
            </div>
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full border-[1.5px] border-foreground bg-brand-lime text-foreground shadow-sm">
                <x-lucide-wallet class="size-5" />
            </span>
        </div>

        <div class="relative mt-6 rounded-2xl border border-white/15 bg-white/5 p-4 sm:p-5">
            @if ($next)
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-brand-lime">{{ __('Jadwal terdekat') }}</p>
                        <p class="mt-1 text-sm font-bold text-white">{{ __('Angsuran berikutnya') }}</p>
                        <p class="mt-1 text-xs text-white/65">
                            {{ $next['product'] ?? '-' }} · {{ __('Angsuran ke-:number', ['number' => $next['number'] ?? '-']) }}
                        </p>
                    </div>
                    <span class="rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-white">
                        {{ $next['status'] ?? '-' }}
                    </span>
                </div>

                <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-2xl font-extrabold tracking-tight text-white">
                            Rp {{ number_format((float) ($next['amount'] ?? 0)) }}
                        </p>
                        <p class="mt-1 text-xs text-white/65">
                            {{ __('Jatuh tempo :date', ['date' => $next['due_date'] ?? '-']) }}
                        </p>
                    </div>
                    <x-ui.button href="{{ $scheduleUrl }}" class="bg-brand-lime text-foreground hover:bg-brand-lime/90" wire:navigate>
                        {{ __('Lihat jadwal angsuran') }}
                    </x-ui.button>
                </div>
            @else
                <p class="text-sm font-semibold text-white/80">{{ __('Belum ada jadwal angsuran aktif.') }}</p>
                <p class="mt-1 text-xs text-white/60">{{ __('Ajukan kredit untuk mulai melihat jadwal angsuran Anda.') }}</p>
            @endif
        </div>
    </div>

    @if (count($loans) > 0)
        <x-ui.button href="{{ route('customer.loans.create') }}" size="lg" class="w-full sm:w-auto" wire:navigate>
            <x-lucide-plus class="size-4" />
            {{ __('Ajukan Kredit') }}
        </x-ui.button>
    @endif

    <div class="space-y-4">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold tracking-tight">{{ __('Pengajuan terbaru') }}</h2>
                <p class="mt-0.5 text-xs font-medium text-muted-foreground">
                    {{ count($loans) > 0 ? __(':count pengajuan', ['count' => count($loans)]) : __('Belum ada pengajuan') }}
                </p>
            </div>
            <x-ui.button href="{{ route('customer.loans') }}" variant="ghost" size="sm" wire:navigate>
                {{ __('Lihat semua') }}
            </x-ui.button>
        </div>

        <x-ui.card class="overflow-hidden">
            @forelse (array_slice($loans, 0, 3) as $loan)
                @php
                    $loanTone = match ($loan['status'] ?? '') { 'Aktif' => 'success', 'Lunas' => 'info', 'Ditolak' => 'danger', default => 'warning' };
                @endphp
                <a
                    href="{{ route('customer.installments', ['loan' => $loan['id']]) }}"
                    wire:navigate
                    class="flex items-center gap-3 border-b border-border px-4 py-4 transition-colors last:border-0 hover:bg-accent/50 sm:px-5"
                >
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-lime text-foreground">
                        <x-lucide-wallet class="size-5" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold">{{ $loan['product'] }}</p>
                        <p class="mt-0.5 text-xs font-medium text-muted-foreground">
                            {{ __('Tenor :tenor bulan', ['tenor' => $loan['tenor_months']]) }}
                            @if (! empty($loan['disbursed_at']))
                                · {{ __('Dicairkan :date', ['date' => $loan['disbursed_at']]) }}
                            @endif
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-col items-end gap-1.5">
                        <p class="text-sm font-extrabold">Rp {{ number_format((float) $loan['amount']) }}</p>
                        <x-ui.badge :tone="$loanTone" size="sm">{{ $loan['status'] }}</x-ui.badge>
                    </div>
                </a>
            @empty
                <div class="p-5 sm:p-6">
                    <x-ui.empty>
                        <x-ui.empty-header>
                            <x-ui.empty-title>{{ __('Belum ada pinjaman') }}</x-ui.empty-title>
                            <x-ui.empty-description>{{ __('Ajukan kredit pertama Anda untuk mulai membangun riwayat.') }}</x-ui.empty-description>
                        </x-ui.empty-header>
                        <x-ui.empty-content>
                            <x-ui.button href="{{ route('customer.loans.create') }}" size="sm" wire:navigate>
                                {{ __('Ajukan Kredit') }}
                            </x-ui.button>
                        </x-ui.empty-content>
                    </x-ui.empty>
                </div>
            @endforelse
        </x-ui.card>
    </div>
</section>
