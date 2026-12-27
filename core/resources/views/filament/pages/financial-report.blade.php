<x-filament-panels::page>
    @php($trial = $this->trialBalance())
    @php($income = $this->incomeStatement())

    <div class="space-y-8">
        <div class="grid gap-4 border-b pb-5 sm:grid-cols-3">
            <div>
                <label for="financial-from" class="block text-xs font-medium text-gray-600">{{ __('Dari') }}</label>
                <input
                    id="financial-from"
                    type="date"
                    wire:model.live="from"
                    class="mt-1.5 w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-xs outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20"
                />
            </div>
            <div>
                <label for="financial-to" class="block text-xs font-medium text-gray-600">{{ __('Sampai') }}</label>
                <input
                    id="financial-to"
                    type="date"
                    wire:model.live="to"
                    class="mt-1.5 w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-xs outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20"
                />
            </div>
            <div>
                <label for="financial-account" class="block text-xs font-medium text-gray-600">{{ __('Akun') }}</label>
                <select
                    id="financial-account"
                    wire:model.live="accountId"
                    class="mt-1.5 w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-xs outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20"
                >
                    @foreach ($this->accounts() as $account)
                        <option value="{{ $account['id'] }}">{{ $account['name'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <dl class="grid divide-y rounded-md bg-white shadow-xs ring-1 ring-gray-950/5 sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4">
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-gray-600">{{ __('Total debit') }}</dt>
                <dd class="mt-1 text-xl font-semibold">Rp {{ number_format($trial['total_debit']) }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-gray-600">{{ __('Total kredit') }}</dt>
                <dd class="mt-1 text-xl font-semibold">Rp {{ number_format($trial['total_credit']) }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-gray-600">{{ __('Status neraca') }}</dt>
                <dd class="mt-1 text-lg font-semibold {{ $trial['balanced'] ? 'text-success-700' : 'text-danger-700' }}">
                    {{ $trial['balanced'] ? __('Seimbang') : __('Tidak seimbang') }}
                </dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium text-gray-600">{{ __('Laba bersih') }}</dt>
                <dd class="mt-1 text-xl font-semibold">Rp {{ number_format($income['net_income']) }}</dd>
            </div>
        </dl>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="overflow-hidden rounded-md bg-white shadow-xs ring-1 ring-gray-950/5">
                <h3 class="border-b px-5 py-4 text-base font-semibold">{{ __('Buku Besar') }}</h3>
                <div class="max-h-96 overflow-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b text-xs font-medium text-gray-600">
                            <tr>
                                <th class="px-5 py-2.5 text-start font-medium">{{ __('Tanggal') }}</th>
                                <th class="px-5 py-2.5 text-start font-medium">{{ __('Referensi') }}</th>
                                <th class="px-5 py-2.5 text-end font-medium">{{ __('Debit') }}</th>
                                <th class="px-5 py-2.5 text-end font-medium">{{ __('Kredit') }}</th>
                                <th class="px-5 py-2.5 text-end font-medium">{{ __('Saldo') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($this->ledger() as $row)
                                <tr>
                                    <td class="px-5 py-2.5">{{ $row['date'] }}</td>
                                    <td class="px-5 py-2.5 font-mono text-xs">{{ $row['reference'] }}</td>
                                    <td class="px-5 py-2.5 text-end">{{ $row['debit'] > 0 ? number_format($row['debit']) : '-' }}</td>
                                    <td class="px-5 py-2.5 text-end">{{ $row['credit'] > 0 ? number_format($row['credit']) : '-' }}</td>
                                    <td class="px-5 py-2.5 text-end font-medium">Rp {{ number_format($row['balance']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-6 text-center text-gray-600">{{ __('Tidak ada jurnal untuk akun ini.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="overflow-hidden rounded-md bg-white shadow-xs ring-1 ring-gray-950/5">
                <h3 class="border-b px-5 py-4 text-base font-semibold">{{ __('Neraca Saldo') }}</h3>
                <div class="max-h-96 overflow-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b text-xs font-medium text-gray-600">
                            <tr>
                                <th class="px-5 py-2.5 text-start font-medium">{{ __('Kode') }}</th>
                                <th class="px-5 py-2.5 text-start font-medium">{{ __('Akun') }}</th>
                                <th class="px-5 py-2.5 text-end font-medium">{{ __('Debit') }}</th>
                                <th class="px-5 py-2.5 text-end font-medium">{{ __('Kredit') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($trial['rows'] as $row)
                                <tr>
                                    <td class="px-5 py-2.5 font-mono text-xs">{{ $row['code'] }}</td>
                                    <td class="px-5 py-2.5">{{ $row['name'] }}</td>
                                    <td class="px-5 py-2.5 text-end">{{ $row['debit'] > 0 ? number_format($row['debit']) : '-' }}</td>
                                    <td class="px-5 py-2.5 text-end">{{ $row['credit'] > 0 ? number_format($row['credit']) : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t bg-gray-50 font-semibold">
                            <tr>
                                <td colspan="2" class="px-5 py-2.5">{{ __('Total') }}</td>
                                <td class="px-5 py-2.5 text-end">{{ number_format($trial['total_debit']) }}</td>
                                <td class="px-5 py-2.5 text-end">{{ number_format($trial['total_credit']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>

        <section class="overflow-hidden rounded-md bg-white shadow-xs ring-1 ring-gray-950/5">
            <h3 class="border-b px-5 py-4 text-base font-semibold">{{ __('Ringkasan Keuangan') }}</h3>
            <dl class="grid divide-y sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4">
                <div class="px-5 py-4">
                    <dt class="text-xs font-medium text-gray-600">{{ __('Pendapatan bunga') }}</dt>
                    <dd class="mt-1 font-semibold">Rp {{ number_format($income['revenue']) }}</dd>
                </div>
                <div class="px-5 py-4">
                    <dt class="text-xs font-medium text-gray-600">{{ __('Beban') }}</dt>
                    <dd class="mt-1 font-semibold">Rp {{ number_format($income['expense']) }}</dd>
                </div>
                <div class="px-5 py-4">
                    <dt class="text-xs font-medium text-gray-600">{{ __('Kas') }}</dt>
                    <dd class="mt-1 font-semibold">Rp {{ number_format($income['cash']) }}</dd>
                </div>
                <div class="px-5 py-4">
                    <dt class="text-xs font-medium text-gray-600">{{ __('Piutang kredit') }}</dt>
                    <dd class="mt-1 font-semibold">Rp {{ number_format($income['receivable']) }}</dd>
                </div>
            </dl>
        </section>
    </div>
</x-filament-panels::page>
