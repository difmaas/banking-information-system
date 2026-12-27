<?php

use App\Contracts\CoreGateway;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Riwayat Kredit')] class extends Component
{
    public array $history = [];

    public function mount(): void
    {
        $this->history = app(CoreGateway::class)->getCustomerCreditHistory(auth()->id());
    }
}; ?>

@php
    $lancarCount = count(array_filter($history, fn (array $item): bool => ($item['status'] ?? '') === 'Lancar'));
    $macetCount = count(array_filter($history, fn (array $item): bool => ($item['status'] ?? '') === 'Macet'));
@endphp

<section class="space-y-6">
    <div>
        <p class="portal-label">{{ __('Catatan SLIK') }}</p>
        <h1 class="portal-section-title mt-1">{{ __('Riwayat Kredit') }}</h1>
        <p class="mt-1 text-sm text-muted-foreground">{{ __('Rekam jejak pinjaman Anda di lembaga keuangan.') }}</p>
    </div>

    @if ($history !== [])
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border-[1.5px] border-foreground bg-card p-4 shadow-sm">
                <p class="portal-label">{{ __('Total catatan') }}</p>
                <p class="mt-2 text-2xl font-extrabold tracking-tight">{{ count($history) }}</p>
            </div>
            <div class="rounded-2xl border-[1.5px] border-foreground bg-brand-lime p-4 text-foreground shadow-sm">
                <p class="portal-label text-foreground/60">{{ __('Kolektibilitas lancar') }}</p>
                <p class="mt-2 text-2xl font-extrabold tracking-tight">{{ $lancarCount }}</p>
            </div>
            <div class="rounded-2xl border-[1.5px] border-foreground bg-brand-pink p-4 text-foreground shadow-sm">
                <p class="portal-label text-foreground/60">{{ __('Catatan macet') }}</p>
                <p class="mt-2 text-2xl font-extrabold tracking-tight">{{ $macetCount }}</p>
            </div>
        </div>
    @endif

    <x-ui.card class="overflow-hidden">
        @forelse ($history as $item)
            @php($tone = match ($item['status'] ?? '') { 'Lancar' => 'success', 'Macet' => 'danger', default => 'warning' })
            <div class="flex items-center gap-3 border-b border-border px-4 py-4 last:border-0 sm:px-5">
                <span @class([
                    'flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground',
                    'bg-brand-sky text-foreground' => $tone === 'success',
                    'bg-brand-pink text-foreground' => $tone === 'danger',
                    'bg-brand-lime text-foreground' => $tone === 'warning',
                ])>
                    <x-lucide-book-open class="size-5" />
                </span>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold">{{ $item['institution'] }}</p>
                    <p class="mt-0.5 text-xs font-medium text-muted-foreground">
                        {{ $item['loan_type'] }} · {{ $item['date'] }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-col items-end gap-1.5">
                    <p class="text-sm font-extrabold tracking-tight">Rp {{ number_format((float) $item['amount']) }}</p>
                    <x-ui.badge :tone="$tone" size="sm">{{ $item['status'] }}</x-ui.badge>
                </div>
            </div>
        @empty
            <div class="p-5 sm:p-6">
                <x-ui.empty>
                    <x-ui.empty-header>
                        <x-ui.empty-title>{{ __('Belum ada riwayat kredit') }}</x-ui.empty-title>
                        <x-ui.empty-description>{{ __('Riwayat akan muncul setelah Anda memiliki pinjaman.') }}</x-ui.empty-description>
                    </x-ui.empty-header>
                </x-ui.empty>
            </div>
        @endforelse
    </x-ui.card>
</section>
