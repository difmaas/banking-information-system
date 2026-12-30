<?php

use App\Contracts\CoreGateway;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Bukti Pembayaran')] class extends Component
{
    public string $reference = '';

    public array $payment = [];

    public array $loan = [];

    public function mount(): void
    {
        $this->reference = (string) request()->query('ref', '');
        $core = app(CoreGateway::class);

        foreach ($core->getCustomerLoans(auth()->id()) as $loan) {
            foreach ($core->getCustomerLoanPayments(auth()->id(), (int) $loan['id']) as $payment) {
                if (($payment['reference'] ?? '') === $this->reference) {
                    $this->payment = $payment;
                    $this->loan = $loan;

                    return;
                }
            }
        }
    }
}; ?>

<section class="space-y-6">
    <div class="flex items-center justify-between print:hidden">
        <x-ui.button href="{{ route('customer.payments') }}" variant="ghost" wire:navigate>
            <x-lucide-arrow-left class="size-4" />
            {{ __('Kembali') }}
        </x-ui.button>
        <x-ui.button x-on:click="window.print()" variant="primary">
            <x-lucide-printer class="size-4" />
            {{ __('Cetak Bukti') }}
        </x-ui.button>
    </div>

    @if ($payment === [])
        <x-ui.alert tone="warning">
            <x-lucide-circle-alert />
            <x-ui.alert-description>{{ __('Bukti pembayaran tidak ditemukan.') }}</x-ui.alert-description>
        </x-ui.alert>
    @else
        @php
            $paymentNumbers = ! empty($payment['installment_numbers'])
                ? $payment['installment_numbers']
                : (isset($payment['installment_number']) ? [$payment['installment_number']] : []);
            $installmentLabel = $paymentNumbers === [] ? '-' : implode(', ', $paymentNumbers);
        @endphp
        <x-ui.card class="mx-auto max-w-2xl overflow-hidden p-0">
            <div class="relative overflow-hidden border-b-[1.5px] border-foreground p-6 text-white sm:p-8" style="background-image: linear-gradient(135deg, #0b0f19 0%, #1e293b 100%)">
                <span aria-hidden="true" class="pointer-events-none absolute -right-12 -top-14 size-40 rounded-full border-[20px] border-white/5"></span>
                <div class="relative flex items-start justify-between gap-4">
                    <div>
                        <x-portal.brand :on-dark="true" compact />
                        <p class="mt-5 text-xs font-semibold text-white/60">{{ __('Banking Information System') }}</p>
                        <h2 class="mt-1 text-xl font-extrabold tracking-tight sm:text-2xl">{{ __('Bukti Pembayaran Angsuran') }}</h2>
                    </div>
                    <span class="inline-flex shrink-0 items-center rounded-full border-[1.5px] border-foreground bg-brand-lime px-3 py-1 text-xs font-bold text-foreground shadow-sm">
                        {{ __('Lunas') }}
                    </span>
                </div>
            </div>

            <div class="p-6 sm:p-8">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                        <dt class="portal-label">{{ __('Nomor Referensi') }}</dt>
                        <dd class="mt-1.5 font-mono text-sm font-bold">{{ $payment['reference'] }}</dd>
                    </div>
                    <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                        <dt class="portal-label">{{ __('Tanggal Bayar') }}</dt>
                        <dd class="mt-1.5 font-bold">{{ $payment['paid_at'] }}</dd>
                    </div>
                    <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                        <dt class="portal-label">{{ __('Produk') }}</dt>
                        <dd class="mt-1.5 font-bold">{{ $loan['product'] ?? '-' }}</dd>
                    </div>
                    <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                        <dt class="portal-label">{{ __('Angsuran Ke') }}</dt>
                        <dd class="mt-1.5 font-bold">{{ $installmentLabel }}</dd>
                    </div>
                    <div class="rounded-2xl border-[1.5px] border-foreground bg-brand-lime px-4 py-4 text-foreground shadow-sm sm:col-span-2">
                        <dt class="portal-label text-foreground/60">{{ __('Nominal Dibayar') }}</dt>
                        <dd class="mt-1.5 text-3xl font-extrabold tracking-tight">Rp {{ number_format((float) $payment['amount']) }}</dd>
                    </div>
                    <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                        <dt class="portal-label">{{ __('Pokok') }}</dt>
                        <dd class="mt-1.5 font-bold">Rp {{ number_format((float) ($payment['principal_amount'] ?? 0)) }}</dd>
                    </div>
                    <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                        <dt class="portal-label">{{ __('Bunga') }}</dt>
                        <dd class="mt-1.5 font-bold">Rp {{ number_format((float) ($payment['interest_amount'] ?? 0)) }}</dd>
                    </div>
                    <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                        <dt class="portal-label">{{ __('Denda') }}</dt>
                        <dd class="mt-1.5 font-bold">Rp {{ number_format((float) ($payment['penalty_amount'] ?? 0)) }}</dd>
                    </div>
                    <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                        <dt class="portal-label">{{ __('Pembayaran Dimuka') }}</dt>
                        <dd class="mt-1.5 font-bold">Rp {{ number_format((float) ($payment['advance_amount'] ?? 0)) }}</dd>
                    </div>
                </dl>

                <p class="mt-8 border-t-[1.5px] border-dashed border-border pt-5 text-xs font-medium leading-5 text-muted-foreground">
                    {{ __('Bukti ini dicatat otomatis oleh sistem dan sah tanpa tanda tangan basah.') }}
                </p>
            </div>
        </x-ui.card>
    @endif
</section>
