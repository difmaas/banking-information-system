<x-filament-panels::page>
    @php($totals = $this->totals())

    <div class="space-y-8">
        <div class="grid gap-4 border-b pb-5 sm:grid-cols-3">
            <div>
                <label for="report-from" class="block text-xs font-medium text-gray-600">{{ __('Dari') }}</label>
                <input
                    id="report-from"
                    type="date"
                    wire:model.live="from"
                    class="mt-1.5 w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-xs outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20"
                />
            </div>
            <div>
                <label for="report-to" class="block text-xs font-medium text-gray-600">{{ __('Sampai') }}</label>
                <input
                    id="report-to"
                    type="date"
                    wire:model.live="to"
                    class="mt-1.5 w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-xs outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20"
                />
            </div>
            <div>
                <label for="report-status" class="block text-xs font-medium text-gray-600">{{ __('Status') }}</label>
                <select
                    id="report-status"
                    wire:model.live="status"
                    class="mt-1.5 w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-xs outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20"
                >
                    <option value="">{{ __('Semua status') }}</option>
                    @foreach (['Diajukan', 'Verifikasi', 'Analisis', 'Disetujui', 'Aktif', 'Lunas', 'Ditolak'] as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <dl class="grid divide-y rounded-md bg-white shadow-xs ring-1 ring-gray-950/5 sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-5">
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-gray-600">{{ __('Total pengajuan') }}</dt>
                <dd class="mt-1 text-2xl font-semibold">{{ $totals['applications'] }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-gray-600">{{ __('Pinjaman aktif') }}</dt>
                <dd class="mt-1 text-2xl font-semibold">{{ $totals['active'] }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-gray-600">{{ __('Total plafond') }}</dt>
                <dd class="mt-1 text-xl font-semibold">Rp {{ number_format($totals['plafond']) }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-gray-600">{{ __('Total outstanding') }}</dt>
                <dd class="mt-1 text-xl font-semibold">Rp {{ number_format($totals['outstanding']) }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-gray-600">{{ __('Angsuran masuk') }}</dt>
                <dd class="mt-1 text-xl font-semibold">Rp {{ number_format($totals['received']) }}</dd>
            </div>
        </dl>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="overflow-hidden rounded-md bg-white shadow-xs ring-1 ring-gray-950/5">
                <h3 class="border-b px-5 py-4 text-base font-semibold">{{ __('Pengajuan per Status') }}</h3>
                <table class="w-full text-sm">
                    <thead class="border-b text-xs font-medium text-gray-600">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-medium">{{ __('Status') }}</th>
                            <th class="px-5 py-2.5 text-end font-medium">{{ __('Jumlah') }}</th>
                            <th class="px-5 py-2.5 text-end font-medium">{{ __('Nominal') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($this->applications() as $row)
                            <tr>
                                <td class="px-5 py-2.5">{{ $row->status }}</td>
                                <td class="px-5 py-2.5 text-end">{{ $row->total }}</td>
                                <td class="px-5 py-2.5 text-end">Rp {{ number_format((float) $row->nominal) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-6 text-center text-gray-600">{{ __('Tidak ada data.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section class="overflow-hidden rounded-md bg-white shadow-xs ring-1 ring-gray-950/5">
                <h3 class="border-b px-5 py-4 text-base font-semibold">{{ __('Portofolio Kredit') }}</h3>
                <div class="max-h-96 overflow-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b text-xs font-medium text-gray-600">
                            <tr>
                                <th class="px-5 py-2.5 text-start font-medium">{{ __('Nasabah') }}</th>
                                <th class="px-5 py-2.5 text-start font-medium">{{ __('Produk') }}</th>
                                <th class="px-5 py-2.5 text-end font-medium">{{ __('Nominal') }}</th>
                                <th class="px-5 py-2.5 text-end font-medium">{{ __('Sisa') }}</th>
                                <th class="px-5 py-2.5 text-start font-medium">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($this->portfolio() as $row)
                                <tr>
                                    <td class="px-5 py-2.5">{{ $row['customer'] }}</td>
                                    <td class="px-5 py-2.5">{{ $row['product'] }}</td>
                                    <td class="px-5 py-2.5 text-end">Rp {{ number_format($row['amount']) }}</td>
                                    <td class="px-5 py-2.5 text-end font-medium">Rp {{ number_format($row['outstanding']) }}</td>
                                    <td class="px-5 py-2.5">{{ $row['status'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-6 text-center text-gray-600">{{ __('Tidak ada data.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <section class="overflow-hidden rounded-md bg-white shadow-xs ring-1 ring-gray-950/5">
            <h3 class="border-b px-5 py-4 text-base font-semibold">{{ __('Angsuran Masuk') }}</h3>
            <div class="max-h-96 overflow-auto">
                <table class="w-full text-sm">
                    <thead class="border-b text-xs font-medium text-gray-600">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-medium">{{ __('Referensi') }}</th>
                            <th class="px-5 py-2.5 text-start font-medium">{{ __('Nasabah') }}</th>
                            <th class="px-5 py-2.5 text-start font-medium">{{ __('Angsuran') }}</th>
                            <th class="px-5 py-2.5 text-end font-medium">{{ __('Nominal') }}</th>
                            <th class="px-5 py-2.5 text-start font-medium">{{ __('Tanggal') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($this->installments() as $row)
                            <tr>
                                <td class="px-5 py-2.5 font-mono text-xs">{{ $row['reference'] }}</td>
                                <td class="px-5 py-2.5">{{ $row['customer'] }}</td>
                                <td class="px-5 py-2.5">{{ $row['installment'] }}</td>
                                <td class="px-5 py-2.5 text-end font-medium">Rp {{ number_format($row['amount']) }}</td>
                                <td class="px-5 py-2.5">{{ $row['paid_at'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-6 text-center text-gray-600">{{ __('Tidak ada data.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
