<x-filament-panels::page>
    @php($payment = $this->payment->loadMissing(['installment', 'loan.customer', 'reversal']))
    @php($isVoid = $payment->reversal !== null)

    <div class="mx-auto max-w-2xl space-y-4">
        <div class="bis-card">
            <div class="relative overflow-hidden bg-bis-ink px-6 py-6 text-white">
                <div class="pointer-events-none absolute -end-12 -top-20 h-44 w-44 rounded-full bg-bis-lime/20 blur-3xl"></div>

                <div class="relative flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="bis-eyebrow text-white/45">{{ config('app.name', 'BIS') }}</p>
                        <h2 class="mt-1 text-xl font-bold tracking-tight text-white">{{ __('Kwitansi Pembayaran') }}</h2>
                        <p class="mt-1.5 font-mono text-xs text-white/60">{{ $payment->reference }}</p>
                    </div>

                    <x-core.pill :tone="$isVoid ? 'danger' : 'lime'">
                        {{ $isVoid ? __('Dibatalkan') : __('Sah') }}
                    </x-core.pill>
                </div>
            </div>

            <div class="bis-card-body space-y-5">
                <div class="rounded-xl border border-bis-line bg-bis-paper px-4 py-3.5">
                    <p class="bis-label">{{ __('Nominal') }}</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight text-bis-ink">
                        Rp {{ number_format((float) $payment->amount, 2, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-bis-muted-foreground">
                        {{ $payment->type }} &middot; {{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}
                    </p>
                </div>

                <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-2">
                    @foreach ([
                        'Referensi' => $payment->reference,
                        'Nasabah' => $payment->loan?->customer?->name ?? '-',
                        'Pengajuan' => 'Loan #'.$payment->loan_id,
                        'Angsuran Ke' => $payment->installment?->number ?? '-',
                        'Jenis' => $payment->type,
                        'Nominal' => 'Rp '.number_format((float) $payment->amount, 2, ',', '.'),
                        'Pokok' => 'Rp '.number_format((float) $payment->principal_amount, 2, ',', '.'),
                        'Bunga' => 'Rp '.number_format((float) $payment->interest_amount, 2, ',', '.'),
                        'Denda' => 'Rp '.number_format((float) $payment->penalty_amount, 2, ',', '.'),
                        'Pembayaran Dimuka' => 'Rp '.number_format((float) $payment->advance_amount, 2, ',', '.'),
                        'Tanggal Bayar' => $payment->paid_at?->format('d/m/Y H:i') ?? '-',
                        'Status' => $isVoid ? 'Dibatalkan' : 'Sah',
                    ] as $label => $value)
                        <div class="flex items-baseline justify-between gap-4 border-b border-dashed border-bis-line pb-2">
                            <dt class="text-xs font-medium text-bis-muted-foreground">{{ $label }}</dt>
                            <dd class="text-right text-sm font-semibold text-bis-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="bis-card-footer no-print justify-end">
                <button type="button" onclick="window.print()" class="bis-btn bis-btn-primary">
                    <x-filament::icon icon="heroicon-m-printer" class="h-4 w-4" />
                    {{ __('Cetak Kwitansi') }}
                </button>
            </div>
        </div>
    </div>
</x-filament-panels::page>
