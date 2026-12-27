@php
    $loan = $criteria['loan'];
    $customer = $loan->customer;
    $items = [
        'Kolektibilitas' => $criteria['collectibility_ok'],
        'Pekerjaan' => $criteria['employment_ok'],
        'Penghasilan' => $criteria['income_ok'],
        'Riwayat Kredit' => $criteria['credit_history_ok'],
    ];
@endphp

<div class="space-y-5 text-sm">
    <dl class="grid gap-3 rounded-md border px-4 py-3 sm:grid-cols-2">
        <div>
            <dt class="text-xs text-gray-600">{{ __('Nasabah') }}</dt>
            <dd class="mt-0.5 font-medium">{{ $customer?->name ?? '-' }}</dd>
        </div>
        <div>
            <dt class="text-xs text-gray-600">{{ __('Nominal Pengajuan') }}</dt>
            <dd class="mt-0.5 font-medium tabular-nums">Rp {{ number_format((float) $loan->amount, 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="text-xs text-gray-600">{{ __('Angsuran per Bulan') }}</dt>
            <dd class="mt-0.5 font-medium tabular-nums">Rp {{ number_format((float) $criteria['monthly_installment'], 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="text-xs text-gray-600">{{ __('Penghasilan Bulanan') }}</dt>
            <dd class="mt-0.5 font-medium tabular-nums">Rp {{ number_format((float) ($customer?->monthly_income ?? 0), 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="text-xs text-gray-600">{{ __('Pekerjaan') }}</dt>
            <dd class="mt-0.5 font-medium">{{ $customer?->occupation ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-xs text-gray-600">{{ __('Kolektibilitas') }}</dt>
            <dd class="mt-0.5 font-medium">{{ $customer?->collectibility ?: '-' }}</dd>
        </div>
    </dl>

    <div>
        <p class="text-xs font-medium text-gray-600">{{ __('4 Kriteria Kelayakan') }}</p>
        <dl class="mt-2 divide-y rounded-md border">
            @foreach ($items as $label => $ok)
                <div class="flex items-center justify-between gap-4 px-4 py-2.5">
                    <dt>{{ $label }}</dt>
                    <dd class="font-medium {{ $ok ? 'text-success-700' : 'text-danger-700' }}">
                        {{ $ok ? __('Sesuai') : __('Tidak') }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>

    <div class="flex items-center justify-between gap-4 rounded-md border px-4 py-3">
        <span class="text-xs font-medium text-gray-600">{{ __('Rekomendasi Sistem') }}</span>
        <span class="font-medium {{ $criteria['recommendation'] === 'Layak' ? 'text-success-700' : 'text-danger-700' }}">
            {{ $criteria['recommendation'] }}
        </span>
    </div>
</div>
