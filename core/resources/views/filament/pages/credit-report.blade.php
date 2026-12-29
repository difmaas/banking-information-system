<x-filament-panels::page>
    @php($totals = $this->totals())
    @php($aging = $this->aging())
    @php($provision = $this->provision())

    <div class="bis-page">
        <x-core.card title="Periode Laporan" description="Filter rentang tanggal dan status untuk data portofolio.">
            <div class="bis-card-body">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="report-from" class="bis-label">{{ __('Dari') }}</label>
                        <input
                            id="report-from"
                            type="date"
                            wire:model.live="from"
                            class="bis-input mt-1.5"
                        />
                    </div>
                    <div>
                        <label for="report-to" class="bis-label">{{ __('Sampai') }}</label>
                        <input
                            id="report-to"
                            type="date"
                            wire:model.live="to"
                            class="bis-input mt-1.5"
                        />
                    </div>
                    <div>
                        <label for="report-status" class="bis-label">{{ __('Status') }}</label>
                        <select
                            id="report-status"
                            wire:model.live="status"
                            class="bis-input mt-1.5"
                        >
                            <option value="">{{ __('Semua status') }}</option>
                            @foreach (['Diajukan', 'Verifikasi', 'Analisis', 'Disetujui', 'Aktif', 'Lunas', 'Ditolak'] as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </x-core.card>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <x-core.stat label="Total pengajuan" :value="$totals['applications']" note="Seluruh pengajuan" accent="ink" />
            <x-core.stat label="Pinjaman aktif" :value="$totals['active']" note="Portofolio berjalan" accent="lime" />
            <x-core.stat label="Total plafond" :value="'Rp '.number_format($totals['plafond'])" note="Nominal disetujui" accent="sky" />
            <x-core.stat label="Total outstanding" :value="'Rp '.number_format($totals['outstanding'])" note="Sisa pokok" accent="pink" />
            <x-core.stat label="Angsuran masuk" :value="'Rp '.number_format($totals['received'])" note="Pembayaran diterima" accent="lime" />
        </div>

        <x-core.card title="Aging & NPL" :meta="__('Per :date', ['date' => $aging['as_of']])">
            <div class="grid divide-y divide-bis-line sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <div class="px-5 py-4">
                    <p class="bis-label">{{ __('Total outstanding aktif') }}</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-bis-ink">Rp {{ number_format($aging['total_outstanding']) }}</p>
                </div>
                <div class="px-5 py-4">
                    <p class="bis-label">{{ __('Outstanding NPL') }}</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-bis-ink">Rp {{ number_format($aging['npl_outstanding']) }}</p>
                </div>
                <div class="px-5 py-4">
                    <p class="bis-label">{{ __('NPL Ratio') }}</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-bis-ink">{{ number_format($aging['npl_ratio'], 2) }}%</p>
                </div>
            </div>

            <div class="bis-table-wrap border-t border-bis-line">
                <table class="bis-table">
                    <thead>
                        <tr>
                            <th>{{ __('Bucket DPD') }}</th>
                            <th class="text-end">{{ __('Jumlah Pinjaman') }}</th>
                            <th class="text-end">{{ __('Outstanding') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($aging['buckets'] as $bucket)
                            <tr>
                                <td class="font-medium">{{ $bucket['bucket'] }}</td>
                                <td class="bis-num">{{ $bucket['count'] }}</td>
                                <td class="bis-num">Rp {{ number_format($bucket['outstanding']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-core.card>

        <x-core.card title="PPKA / CKPN" :meta="__('Per :date', ['date' => $provision['as_of']])">
            <div class="grid divide-y divide-bis-line sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <div class="px-5 py-4">
                    <p class="bis-label">{{ __('Total eksposur aktif') }}</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-bis-ink">Rp {{ number_format($provision['total_exposure']) }}</p>
                </div>
                <div class="px-5 py-4">
                    <p class="bis-label">{{ __('Saldo PPKA') }}</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-bis-ink">Rp {{ number_format($provision['total_provision']) }}</p>
                </div>
                <div class="px-5 py-4">
                    <p class="bis-label">{{ __('Cakupan PPKA') }}</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-bis-ink">
                        {{ $provision['total_exposure'] > 0 ? number_format($provision['total_provision'] / $provision['total_exposure'] * 100, 2) : '0.00' }}%
                    </p>
                </div>
            </div>

            <div class="bis-table-wrap border-t border-bis-line">
                <table class="bis-table">
                    <thead>
                        <tr>
                            <th>{{ __('Kolektibilitas') }}</th>
                            <th class="text-end">{{ __('Tarif') }}</th>
                            <th class="text-end">{{ __('Jumlah Pinjaman') }}</th>
                            <th class="text-end">{{ __('Eksposur') }}</th>
                            <th class="text-end">{{ __('PPKA') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($provision['buckets'] as $bucket)
                            <tr>
                                <td class="font-medium">{{ $bucket['collectibility'] }}</td>
                                <td class="bis-num">{{ number_format($bucket['rate'], 2) }}%</td>
                                <td class="bis-num">{{ $bucket['count'] }}</td>
                                <td class="bis-num">Rp {{ number_format($bucket['exposure']) }}</td>
                                <td class="bis-num">Rp {{ number_format($bucket['provision']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-core.card>

        <div class="grid gap-5 lg:grid-cols-2">
            <x-core.card title="Pengajuan per Status">
                <div class="bis-table-wrap">
                    <table class="bis-table">
                        <thead>
                            <tr>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Jumlah') }}</th>
                                <th class="text-end">{{ __('Nominal') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->applications() as $row)
                                <tr>
                                    <td><x-core.pill tone="neutral">{{ $row->status }}</x-core.pill></td>
                                    <td class="bis-num">{{ $row->total }}</td>
                                    <td class="bis-num">Rp {{ number_format((float) $row->nominal) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-8 text-center text-bis-muted-foreground">{{ __('Tidak ada data.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-core.card>

            <x-core.card title="Portofolio Kredit">
                <div class="bis-table-wrap max-h-96 overflow-y-auto">
                    <table class="bis-table">
                        <thead>
                            <tr>
                                <th>{{ __('Nasabah') }}</th>
                                <th>{{ __('Produk') }}</th>
                                <th class="text-end">{{ __('Nominal') }}</th>
                                <th class="text-end">{{ __('Sisa') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->portfolio() as $row)
                                <tr>
                                    <td class="font-medium">{{ $row['customer'] }}</td>
                                    <td class="text-bis-muted-foreground">{{ $row['product'] }}</td>
                                    <td class="bis-num">Rp {{ number_format($row['amount']) }}</td>
                                    <td class="bis-num font-semibold">Rp {{ number_format($row['outstanding']) }}</td>
                                    <td>
                                        <x-core.pill :tone="$row['status'] === 'Aktif' ? 'success' : ($row['status'] === 'Ditolak' ? 'danger' : 'neutral')">
                                            {{ $row['status'] }}
                                        </x-core.pill>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-bis-muted-foreground">{{ __('Tidak ada data.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-core.card>
        </div>

        <x-core.card title="Angsuran Masuk">
            <div class="bis-table-wrap max-h-96 overflow-y-auto">
                <table class="bis-table">
                    <thead>
                        <tr>
                            <th>{{ __('Referensi') }}</th>
                            <th>{{ __('Nasabah') }}</th>
                            <th>{{ __('Angsuran') }}</th>
                            <th class="text-end">{{ __('Nominal') }}</th>
                            <th>{{ __('Tanggal') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->installments() as $row)
                            <tr>
                                <td class="font-mono text-xs font-medium">{{ $row['reference'] }}</td>
                                <td>{{ $row['customer'] }}</td>
                                <td class="text-bis-muted-foreground">{{ $row['installment'] }}</td>
                                <td class="bis-num font-semibold">Rp {{ number_format($row['amount']) }}</td>
                                <td class="text-bis-muted-foreground">{{ $row['paid_at'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-bis-muted-foreground">{{ __('Tidak ada data.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-core.card>
    </div>
</x-filament-panels::page>
