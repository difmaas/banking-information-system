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
        <p class="text-gray-600">{{ __('Analisis kelayakan belum tersedia.') }}</p>
    @else
        <dl class="grid gap-4 border-b pb-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-gray-600">{{ __('Analis') }}</dt>
                <dd class="mt-1 font-medium">{{ $analysis->analyst?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-600">{{ __('Rekomendasi Sistem') }}</dt>
                <dd class="mt-1 font-medium">{{ $analysis->recommendation }}</dd>
            </div>
        </dl>

        <div>
            <p class="text-xs font-medium text-gray-600">{{ __('4 Kriteria') }}</p>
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

        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-gray-600">{{ __('Hasil Survei') }}</dt>
                <dd class="mt-1 whitespace-pre-line">{{ $analysis->survey_result ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-600">{{ __('Data Jaminan') }}</dt>
                <dd class="mt-1 whitespace-pre-line">{{ $analysis->collateral ?? '-' }}</dd>
            </div>
        </dl>
    @endif
</div>
