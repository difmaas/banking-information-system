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
        <p class="border border-dashed border-bis-line bg-bis-paper px-4 py-6 text-center text-bis-muted-foreground">
            {{ __('Analisis kelayakan belum tersedia.') }}
        </p>
    @else
        <dl class="grid gap-4 border border-bis-line px-4 py-3 sm:grid-cols-2">
            <div>
                <dt class="bis-label">{{ __('Analis') }}</dt>
                <dd class="mt-1 font-medium text-bis-ink">{{ $analysis->analyst?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="bis-label">{{ __('Rekomendasi sistem') }}</dt>
                <dd class="mt-1">
                    <x-core.pill :tone="$analysis->recommendation === 'Layak' ? 'success' : 'danger'">
                        {{ $analysis->recommendation }}
                    </x-core.pill>
                </dd>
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

        <dl class="grid gap-4 sm:grid-cols-2">
            <div class="border border-bis-line p-4">
                <dt class="bis-label">{{ __('Hasil survei') }}</dt>
                <dd class="mt-1.5 whitespace-pre-line text-bis-ink">{{ $analysis->survey_result ?? '-' }}</dd>
            </div>
            <div class="border border-bis-line p-4">
                <dt class="bis-label">{{ __('Data jaminan') }}</dt>
                <dd class="mt-1.5 whitespace-pre-line text-bis-ink">{{ $analysis->collateral ?? '-' }}</dd>
            </div>
        </dl>
    @endif
</div>
