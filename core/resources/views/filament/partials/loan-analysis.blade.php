@php
    $items = $analysis === null ? [] : [
        'Kolektibilitas' => $analysis->collectibility_ok,
        'Pekerjaan' => $analysis->employment_ok,
        'Penghasilan' => $analysis->income_ok,
        'Riwayat Kredit' => $analysis->credit_history_ok,
    ];
@endphp

<div class="space-y-5 text-sm">
    @if ($analysis === null)
        <p class="rounded-xl border border-dashed border-bis-line bg-bis-paper px-4 py-6 text-center text-bis-muted-foreground">
            {{ __('Analisis kelayakan belum tersedia.') }}
        </p>
    @else
        <dl class="grid gap-3 rounded-xl border border-bis-line bg-bis-paper/60 px-4 py-3 sm:grid-cols-2">
            <div>
                <dt class="bis-label">{{ __('Analis') }}</dt>
                <dd class="mt-1 font-semibold text-bis-ink">{{ $analysis->analyst?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="bis-label">{{ __('Rekomendasi Sistem') }}</dt>
                <dd class="mt-1">
                    <x-core.pill :tone="$analysis->recommendation === 'Layak' ? 'success' : 'danger'">
                        {{ $analysis->recommendation }}
                    </x-core.pill>
                </dd>
            </div>
        </dl>

        <div>
            <p class="bis-label">{{ __('4 Kriteria') }}</p>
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

        <dl class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-bis-line bg-white p-4">
                <dt class="bis-label">{{ __('Hasil Survei') }}</dt>
                <dd class="mt-1.5 whitespace-pre-line font-medium text-bis-ink">{{ $analysis->survey_result ?? '-' }}</dd>
            </div>
            <div class="rounded-xl border border-bis-line bg-white p-4">
                <dt class="bis-label">{{ __('Data Jaminan') }}</dt>
                <dd class="mt-1.5 whitespace-pre-line font-medium text-bis-ink">{{ $analysis->collateral ?? '-' }}</dd>
            </div>
        </dl>
    @endif
</div>
