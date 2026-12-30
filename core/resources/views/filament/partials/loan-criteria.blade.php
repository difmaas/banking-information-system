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
    <dl class="grid gap-4 border border-bis-line px-4 py-3 sm:grid-cols-2">
        <div>
            <dt class="bis-label">{{ __('Nasabah') }}</dt>
            <dd class="mt-1 font-medium text-bis-ink">{{ $customer?->name ?? '-' }}</dd>
        </div>
        <div>
            <dt class="bis-label">{{ __('Nominal pengajuan') }}</dt>
            <dd class="mt-1 font-medium tabular-nums text-bis-ink">Rp {{ number_format((float) $loan->amount, 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="bis-label">{{ __('Angsuran per bulan') }}</dt>
            <dd class="mt-1 font-medium tabular-nums text-bis-ink">Rp {{ number_format((float) $criteria['monthly_installment'], 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="bis-label">{{ __('Penghasilan bulanan') }}</dt>
            <dd class="mt-1 font-medium tabular-nums text-bis-ink">Rp {{ number_format((float) ($customer?->monthly_income ?? 0), 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="bis-label">{{ __('Pekerjaan') }}</dt>
            <dd class="mt-1 font-medium text-bis-ink">{{ $customer?->occupation ?: '-' }}</dd>
        </div>
        <div>
            <dt class="bis-label">{{ __('Kolektibilitas') }}</dt>
            <dd class="mt-1 font-medium text-bis-ink">{{ $customer?->collectibility ?: '-' }}</dd>
        </div>
    </dl>

    <div>
        <p class="bis-label">{{ __('Empat kriteria kelayakan') }}</p>
        <dl class="mt-2 divide-y divide-bis-line-soft border border-bis-line">
            @foreach ($items as $label => $ok)
                <div class="flex items-center justify-between gap-4 px-4 py-2.5">
                    <dt class="text-bis-ink">{{ $label }}</dt>
                    <dd>
                        <x-core.pill :tone="$ok ? 'success' : 'danger'">
                            {{ $ok ? __('Sesuai') : __('Tidak sesuai') }}
                        </x-core.pill>
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>

    <div class="flex items-center justify-between gap-4 border border-bis-line bg-bis-paper px-4 py-3">
        <span class="bis-label">{{ __('Rekomendasi sistem') }}</span>
        <x-core.pill :tone="$criteria['recommendation'] === 'Layak' ? 'success' : 'danger'">
            {{ $criteria['recommendation'] }}
        </x-core.pill>
    </div>
</div>
