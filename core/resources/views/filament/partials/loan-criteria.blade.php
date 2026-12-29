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
    <dl class="grid gap-3 rounded-xl border border-bis-line bg-bis-paper/60 px-4 py-3 sm:grid-cols-2">
        <div>
            <dt class="bis-label">{{ __('Nasabah') }}</dt>
            <dd class="mt-1 font-semibold text-bis-ink">{{ $customer?->name ?? '-' }}</dd>
        </div>
        <div>
            <dt class="bis-label">{{ __('Nominal Pengajuan') }}</dt>
            <dd class="mt-1 font-semibold tabular-nums text-bis-ink">Rp {{ number_format((float) $loan->amount, 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="bis-label">{{ __('Angsuran per Bulan') }}</dt>
            <dd class="mt-1 font-semibold tabular-nums text-bis-ink">Rp {{ number_format((float) $criteria['monthly_installment'], 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="bis-label">{{ __('Penghasilan Bulanan') }}</dt>
            <dd class="mt-1 font-semibold tabular-nums text-bis-ink">Rp {{ number_format((float) ($customer?->monthly_income ?? 0), 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="bis-label">{{ __('Pekerjaan') }}</dt>
            <dd class="mt-1 font-semibold text-bis-ink">{{ $customer?->occupation ?: '-' }}</dd>
        </div>
        <div>
            <dt class="bis-label">{{ __('Kolektibilitas') }}</dt>
            <dd class="mt-1 font-semibold text-bis-ink">{{ $customer?->collectibility ?: '-' }}</dd>
        </div>
    </dl>

    <div>
        <p class="bis-label">{{ __('4 Kriteria Kelayakan') }}</p>
        <dl class="mt-2 divide-y divide-bis-line overflow-hidden rounded-xl border border-bis-line bg-white">
            @foreach ($items as $label => $ok)
                <div class="flex items-center justify-between gap-4 px-4 py-2.5">
                    <dt class="font-medium text-bis-ink">{{ $label }}</dt>
                    <dd>
                        <x-core.pill :tone="$ok ? 'success' : 'danger'">
                            {{ $ok ? __('Sesuai') : __('Tidak') }}
                        </x-core.pill>
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>

    <div class="flex items-center justify-between gap-4 rounded-xl border border-bis-line bg-bis-ink px-4 py-3.5">
        <span class="bis-label text-white/55">{{ __('Rekomendasi Sistem') }}</span>
        <x-core.pill :tone="$criteria['recommendation'] === 'Layak' ? 'success' : 'danger'">
            {{ $criteria['recommendation'] }}
        </x-core.pill>
    </div>
</div>
