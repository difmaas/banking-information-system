<x-filament-panels::page>
    @php($payment = $this->payment->loadMissing(['installment', 'loan.customer', 'reversal']))

    <div class="mx-auto max-w-2xl overflow-hidden rounded-md bg-white shadow-xs ring-1 ring-gray-950/5">
        <div class="border-b border-s-4 border-s-primary-600 px-6 py-5">
            <p class="text-xs font-medium text-gray-600">{{ config('app.name', 'BIS') }}</p>
            <h2 class="mt-1 text-lg font-semibold">{{ __('Kwitansi Pembayaran') }}</h2>
        </div>

        <dl class="divide-y px-6">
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
                'Status' => $payment->reversal === null ? 'Sah' : 'Dibatalkan',
            ] as $label => $value)
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-sm text-gray-600">{{ $label }}</dt>
                    <dd class="text-sm font-medium">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</x-filament-panels::page>
