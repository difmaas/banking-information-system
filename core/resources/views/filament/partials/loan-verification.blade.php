@php
    $customer = $loan->customer;
    $documents = $customer?->documents ?? collect();
    $creditHistories = $customer?->creditHistories ?? collect();
@endphp

<div class="space-y-5 text-sm">
    <div>
        <p class="text-xs font-medium text-gray-600">{{ __('Data Pengajuan') }}</p>
        <dl class="mt-2 grid gap-3 rounded-md border px-4 py-3 sm:grid-cols-3">
            <div>
                <dt class="text-xs text-gray-600">{{ __('Nominal') }}</dt>
                <dd class="mt-0.5 font-medium tabular-nums">Rp {{ number_format((float) $loan->amount, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-600">{{ __('Tenor') }}</dt>
                <dd class="mt-0.5 font-medium">{{ $loan->tenor_months }} {{ __('bulan') }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-600">{{ __('Tujuan') }}</dt>
                <dd class="mt-0.5 font-medium">{{ $loan->purpose ?: '-' }}</dd>
            </div>
        </dl>
    </div>

    <div>
        <p class="text-xs font-medium text-gray-600">{{ __('Profil Nasabah') }}</p>
        @if ($customer === null)
            <p class="mt-2 text-gray-600">{{ __('Data nasabah tidak tersedia.') }}</p>
        @else
            <dl class="mt-2 grid gap-3 rounded-md border px-4 py-3 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-gray-600">{{ __('Nama') }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $customer->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-600">{{ __('NIK') }}</dt>
                    <dd class="mt-0.5 font-medium tabular-nums">{{ $customer->nik }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-600">{{ __('Email') }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $customer->email ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-600">{{ __('Nomor HP') }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $customer->phone ?: '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-gray-600">{{ __('Alamat') }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $customer->address ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-600">{{ __('Pekerjaan') }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $customer->occupation ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-600">{{ __('Lama Bekerja') }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $customer->work_duration !== null ? $customer->work_duration.' '.__('tahun') : '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-600">{{ __('Penghasilan Bulanan') }}</dt>
                    <dd class="mt-0.5 font-medium tabular-nums">Rp {{ number_format((float) ($customer->monthly_income ?? 0), 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-600">{{ __('Pengeluaran Bulanan') }}</dt>
                    <dd class="mt-0.5 font-medium tabular-nums">Rp {{ number_format((float) ($customer->monthly_expense ?? 0), 0, ',', '.') }}</dd>
                </div>
            </dl>
        @endif
    </div>

    <div>
        <p class="text-xs font-medium text-gray-600">{{ __('Dokumen Nasabah') }}</p>
        @if ($documents->isEmpty())
            <p class="mt-2 text-gray-600">{{ __('Belum ada dokumen diunggah.') }}</p>
        @else
            <div class="mt-2 overflow-hidden rounded-md border">
                <table class="w-full text-left">
                    <thead class="border-b bg-gray-50 text-xs text-gray-600">
                        <tr>
                            <th class="px-4 py-2 font-medium">{{ __('Jenis') }}</th>
                            <th class="px-4 py-2 font-medium">{{ __('Nama Berkas') }}</th>
                            <th class="px-4 py-2 text-right font-medium">{{ __('Ukuran') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($documents as $document)
                            <tr>
                                <td class="px-4 py-2 uppercase">{{ $document->type }}</td>
                                <td class="px-4 py-2">{{ $document->name }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ number_format(($document->size ?? 0) / 1024, 0) }} KB</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div>
        <p class="text-xs font-medium text-gray-600">{{ __('Riwayat Kredit') }}</p>
        @if ($creditHistories->isEmpty())
            <p class="mt-2 text-gray-600">{{ __('Belum ada riwayat kredit.') }}</p>
        @else
            <div class="mt-2 overflow-hidden rounded-md border">
                <table class="w-full text-left">
                    <thead class="border-b bg-gray-50 text-xs text-gray-600">
                        <tr>
                            <th class="px-4 py-2 font-medium">{{ __('Institusi') }}</th>
                            <th class="px-4 py-2 font-medium">{{ __('Jenis') }}</th>
                            <th class="px-4 py-2 text-right font-medium">{{ __('Nominal') }}</th>
                            <th class="px-4 py-2 font-medium">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($creditHistories as $history)
                            <tr>
                                <td class="px-4 py-2">{{ $history->institution }}</td>
                                <td class="px-4 py-2">{{ $history->loan_type }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">Rp {{ number_format((float) $history->amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-2">{{ $history->status }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
