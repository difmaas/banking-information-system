<x-filament-panels::page>
    @php($trial = $this->trialBalance())
    @php($income = $this->incomeStatement())

    <div class="bis-page">
        <x-core.card title="Periode & Akun" description="Pilih rentang tanggal dan akun buku besar yang ingin ditinjau.">
            <div class="bis-card-body">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="financial-from" class="bis-label">{{ __('Dari') }}</label>
                        <input
                            id="financial-from"
                            type="date"
                            wire:model.live="from"
                            class="bis-input mt-1.5"
                        />
                    </div>
                    <div>
                        <label for="financial-to" class="bis-label">{{ __('Sampai') }}</label>
                        <input
                            id="financial-to"
                            type="date"
                            wire:model.live="to"
                            class="bis-input mt-1.5"
                        />
                    </div>
                    <div>
                        <label for="financial-account" class="bis-label">{{ __('Akun') }}</label>
                        <select
                            id="financial-account"
                            wire:model.live="accountId"
                            class="bis-input mt-1.5"
                        >
                            @foreach ($this->accounts() as $account)
                                <option value="{{ $account['id'] }}">{{ $account['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </x-core.card>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-core.stat label="Total debit" :value="'Rp '.number_format($trial['total_debit'])" note="Mutasi debit" accent="lime" />
            <x-core.stat label="Total kredit" :value="'Rp '.number_format($trial['total_credit'])" note="Mutasi kredit" accent="sky" />
            <div class="bis-stat {{ $trial['balanced'] ? 'bis-accent-lime' : 'bis-accent-pink' }}">
                <p class="bis-stat-label">{{ __('Status neraca') }}</p>
                <p class="bis-stat-value {{ $trial['balanced'] ? 'text-emerald-700' : 'text-red-700' }}">
                    {{ $trial['balanced'] ? __('Seimbang') : __('Tidak seimbang') }}
                </p>
                <p class="bis-stat-note">{{ $trial['balanced'] ? __('Debit dan kredit seimbang') : __('Periksa jurnal tidak seimbang') }}</p>
            </div>
            <x-core.stat label="Laba bersih" :value="'Rp '.number_format($income['net_income'])" note="Pendapatan dikurangi beban" accent="pink" />
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <x-core.card title="Buku Besar" :description="__('Mutasi akun terpilih pada periode laporan.')">
                <div class="bis-table-wrap max-h-96 overflow-y-auto">
                    <table class="bis-table">
                        <thead>
                            <tr>
                                <th>{{ __('Tanggal') }}</th>
                                <th>{{ __('Referensi') }}</th>
                                <th class="text-end">{{ __('Debit') }}</th>
                                <th class="text-end">{{ __('Kredit') }}</th>
                                <th class="text-end">{{ __('Saldo') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->ledger() as $row)
                                <tr>
                                    <td class="whitespace-nowrap text-bis-muted-foreground">{{ $row['date'] }}</td>
                                    <td class="font-mono text-xs font-medium">{{ $row['reference'] }}</td>
                                    <td class="bis-num">{{ $row['debit'] > 0 ? number_format($row['debit']) : '-' }}</td>
                                    <td class="bis-num">{{ $row['credit'] > 0 ? number_format($row['credit']) : '-' }}</td>
                                    <td class="bis-num font-semibold">Rp {{ number_format($row['balance']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-bis-muted-foreground">{{ __('Tidak ada jurnal untuk akun ini.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-core.card>

            <x-core.card title="Neraca Saldo">
                <div class="bis-table-wrap max-h-96 overflow-y-auto">
                    <table class="bis-table">
                        <thead>
                            <tr>
                                <th>{{ __('Kode') }}</th>
                                <th>{{ __('Akun') }}</th>
                                <th class="text-end">{{ __('Debit') }}</th>
                                <th class="text-end">{{ __('Kredit') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($trial['rows'] as $row)
                                <tr>
                                    <td class="font-mono text-xs font-medium">{{ $row['code'] }}</td>
                                    <td>{{ $row['name'] }}</td>
                                    <td class="bis-num">{{ $row['debit'] > 0 ? number_format($row['debit']) : '-' }}</td>
                                    <td class="bis-num">{{ $row['credit'] > 0 ? number_format($row['credit']) : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">{{ __('Total') }}</td>
                                <td class="bis-num">{{ number_format($trial['total_debit']) }}</td>
                                <td class="bis-num">{{ number_format($trial['total_credit']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-core.card>
        </div>

        <x-core.card title="Ringkasan Keuangan">
            <div class="grid divide-y divide-bis-line sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4">
                <div class="px-5 py-4">
                    <p class="bis-label">{{ __('Pendapatan bunga') }}</p>
                    <p class="mt-1 font-bold tracking-tight text-bis-ink">Rp {{ number_format($income['revenue']) }}</p>
                </div>
                <div class="px-5 py-4">
                    <p class="bis-label">{{ __('Beban') }}</p>
                    <p class="mt-1 font-bold tracking-tight text-bis-ink">Rp {{ number_format($income['expense']) }}</p>
                </div>
                <div class="px-5 py-4">
                    <p class="bis-label">{{ __('Kas') }}</p>
                    <p class="mt-1 font-bold tracking-tight text-bis-ink">Rp {{ number_format($income['cash']) }}</p>
                </div>
                <div class="px-5 py-4">
                    <p class="bis-label">{{ __('Piutang kredit') }}</p>
                    <p class="mt-1 font-bold tracking-tight text-bis-ink">Rp {{ number_format($income['receivable']) }}</p>
                </div>
            </div>
        </x-core.card>
    </div>
</x-filament-panels::page>
