<x-filament-panels::page>
    @php($payment = $this->payment->loadMissing(['installment', 'allocations.installment', 'loan.customer', 'reversal']))
    @php($isVoid = $payment->reversal !== null)
    @php($installmentNumbers = $payment->installmentNumbers())
    @php($installmentLabel = $installmentNumbers !== [] ? implode(', ', $installmentNumbers) : '-')

    <div class="mx-auto max-w-2xl">
        <div class="bis-card">
            <div class="bis-card-header">
                <div class="min-w-0">
                    <p class="bis-eyebrow">{{ config('app.name', 'BIS') }}</p>
                    <h2 class="bis-card-title mt-1 text-lg">{{ __('Kwitansi Pembayaran') }}</h2>
                    <p class="mt-1 font-mono text-xs text-bis-muted-foreground">{{ $payment->reference }}</p>
                </div>

                <x-core.pill :tone="$isVoid ? 'danger' : 'success'">
                    {{ $isVoid ? __('Dibatalkan') : __('Sah') }}
                </x-core.pill>
            </div>

            <div class="bis-card-body space-y-4">
                <div class="border-b border-bis-line pb-4">
                    <p class="bis-label">{{ __('Nominal') }}</p>
                    <p class="mt-1 text-2xl font-semibold tracking-tight text-bis-ink">
                        Rp {{ number_format((float) $payment->amount, 2, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-bis-muted-foreground">
                        {{ $payment->type }} &middot; {{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}
                    </p>
                </div>

                <dl class="grid gap-x-8 sm:grid-cols-2">
                    @foreach ([
                        'Referensi' => $payment->reference,
                        'Nasabah' => $payment->loan?->customer?->name ?? '-',
                        'Pengajuan' => 'Loan #'.$payment->loan_id,
                        'Angsuran Ke' => $installmentLabel,
                        'Jenis' => $payment->type,
                        'Nominal' => 'Rp '.number_format((float) $payment->amount, 2, ',', '.'),
                        'Pokok' => 'Rp '.number_format((float) $payment->principal_amount, 2, ',', '.'),
                        'Bunga' => 'Rp '.number_format((float) $payment->interest_amount, 2, ',', '.'),
                        'Denda' => 'Rp '.number_format((float) $payment->penalty_amount, 2, ',', '.'),
                        'Pembayaran Dimuka' => 'Rp '.number_format((float) $payment->advance_amount, 2, ',', '.'),
                        'Tanggal Bayar' => $payment->paid_at?->format('d/m/Y H:i') ?? '-',
                        'Status' => $isVoid ? 'Dibatalkan' : 'Sah',
                    ] as $label => $value)
                        <div class="flex items-baseline justify-between gap-4 border-b border-bis-line-soft py-2">
                            <dt class="text-xs text-bis-muted-foreground">{{ $label }}</dt>
                            <dd class="text-right text-sm font-medium text-bis-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="bis-card-footer no-print justify-end">
                <button type="button" onclick="window.print()" class="bis-btn bis-btn-primary">
                    {{ __('Cetak Kwitansi') }}
                </button>
            </div>
        </div>
    </div>
</x-filament-panels::page>
