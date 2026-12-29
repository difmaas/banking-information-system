@php
    $customer = $loan->customer;
    $documents = $customer?->documents ?? collect();
    $creditHistories = $customer?->creditHistories ?? collect();
@endphp

<div class="space-y-5 text-sm">
    <div>
        <p class="bis-label">{{ __('Data Pengajuan') }}</p>
        <dl class="mt-2 grid gap-3 rounded-xl border border-bis-line bg-bis-paper/60 px-4 py-3 sm:grid-cols-3">
            <div>
                <dt class="bis-label">{{ __('Nominal') }}</dt>
                <dd class="mt-1 font-semibold tabular-nums text-bis-ink">Rp {{ number_format((float) $loan->amount, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="bis-label">{{ __('Tenor') }}</dt>
                <dd class="mt-1 font-semibold text-bis-ink">{{ $loan->tenor_months }} {{ __('bulan') }}</dd>
            </div>
            <div>
                <dt class="bis-label">{{ __('Tujuan') }}</dt>
                <dd class="mt-1 font-semibold text-bis-ink">{{ $loan->purpose ?: '-' }}</dd>
            </div>
        </dl>
    </div>

    <div>
        <p class="bis-label">{{ __('Profil Nasabah') }}</p>
        @if ($customer === null)
            <p class="mt-2 text-bis-muted-foreground">{{ __('Data nasabah tidak tersedia.') }}</p>
        @else
            <dl class="mt-2 grid gap-3 rounded-xl border border-bis-line bg-white px-4 py-3 sm:grid-cols-2">
                <div>
                    <dt class="bis-label">{{ __('Nama') }}</dt>
                    <dd class="mt-1 font-semibold text-bis-ink">{{ $customer->name }}</dd>
                </div>
                <div>
                    <dt class="bis-label">{{ __('NIK') }}</dt>
                    <dd class="mt-1 font-semibold tabular-nums text-bis-ink">{{ $customer->nik }}</dd>
                </div>
                <div>
                    <dt class="bis-label">{{ __('Email') }}</dt>
                    <dd class="mt-1 font-semibold text-bis-ink">{{ $customer->email ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="bis-label">{{ __('Nomor HP') }}</dt>
                    <dd class="mt-1 font-semibold text-bis-ink">{{ $customer->phone ?: '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="bis-label">{{ __('Alamat') }}</dt>
                    <dd class="mt-1 font-semibold text-bis-ink">{{ $customer->address ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="bis-label">{{ __('Pekerjaan') }}</dt>
                    <dd class="mt-1 font-semibold text-bis-ink">{{ $customer->occupation ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="bis-label">{{ __('Lama Bekerja') }}</dt>
                    <dd class="mt-1 font-semibold text-bis-ink">{{ $customer->work_duration !== null ? $customer->work_duration.' '.__('tahun') : '-' }}</dd>
                </div>
                <div>
                    <dt class="bis-label">{{ __('Penghasilan Bulanan') }}</dt>
                    <dd class="mt-1 font-semibold tabular-nums text-bis-ink">Rp {{ number_format((float) ($customer->monthly_income ?? 0), 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt class="bis-label">{{ __('Pengeluaran Bulanan') }}</dt>
                    <dd class="mt-1 font-semibold tabular-nums text-bis-ink">Rp {{ number_format((float) ($customer->monthly_expense ?? 0), 0, ',', '.') }}</dd>
                </div>
            </dl>
        @endif
    </div>

    <div>
        <p class="bis-label">{{ __('Dokumen Nasabah') }}</p>
        @if ($documents->isEmpty())
            <p class="mt-2 rounded-xl border border-dashed border-bis-line bg-bis-paper px-4 py-5 text-center text-bis-muted-foreground">
                {{ __('Belum ada dokumen diunggah.') }}
            </p>
        @else
            <div class="bis-table-wrap mt-2 overflow-hidden rounded-xl border border-bis-line">
                <table class="bis-table">
                    <thead>
                        <tr>
                            <th>{{ __('Jenis') }}</th>
                            <th>{{ __('Nama Berkas') }}</th>
                            <th class="text-end">{{ __('Ukuran') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($documents as $document)
                            <tr>
                                <td>
                                    <x-core.pill tone="neutral">{{ strtoupper($document->type) }}</x-core.pill>
                                </td>
                                <td class="font-medium">{{ $document->name }}</td>
                                <td class="bis-num">{{ number_format(($document->size ?? 0) / 1024, 0) }} KB</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div>
        <p class="bis-label">{{ __('Riwayat Kredit') }}</p>
        @if ($creditHistories->isEmpty())
            <p class="mt-2 rounded-xl border border-dashed border-bis-line bg-bis-paper px-4 py-5 text-center text-bis-muted-foreground">
                {{ __('Belum ada riwayat kredit.') }}
            </p>
        @else
            <div class="bis-table-wrap mt-2 overflow-hidden rounded-xl border border-bis-line">
                <table class="bis-table">
                    <thead>
                        <tr>
                            <th>{{ __('Institusi') }}</th>
                            <th>{{ __('Jenis') }}</th>
                            <th class="text-end">{{ __('Nominal') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($creditHistories as $history)
                            <tr>
                                <td class="font-medium">{{ $history->institution }}</td>
                                <td class="text-bis-muted-foreground">{{ $history->loan_type }}</td>
                                <td class="bis-num font-semibold">Rp {{ number_format((float) $history->amount, 0, ',', '.') }}</td>
                                <td>
                                    <x-core.pill :tone="in_array($history->status, ['Lancar', 'Lunas'], true) ? 'success' : 'warning'">
                                        {{ $history->status }}
                                    </x-core.pill>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
