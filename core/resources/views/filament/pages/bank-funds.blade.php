<x-filament-panels::page>
    @php($summary = $this->summary())

    <div class="bis-page">
        <x-core.card
            title="{{ $summary['name'] }}"
            description="{{ $summary['bank_name'] }} · Rekening {{ $summary['account_number'] }} · Akun GL {{ $summary['gl_account_code'] }}"
        >
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <x-core.stat
                    label="Dana bank tersedia"
                    :value="'Rp '.number_format($summary['balance'], 2, ',', '.')"
                    note="Saldo akun Kas pada buku besar"
                />
                <x-core.stat
                    label="Saldo awal"
                    :value="'Rp '.number_format($summary['initial_balance'], 2, ',', '.')"
                    note="Modal awal rekening bank"
                />
                <x-core.stat
                    label="Total pencairan"
                    :value="'Rp '.number_format($summary['total_disbursed'], 2, ',', '.')"
                    note="Dana keluar untuk pencairan kredit"
                />
                <x-core.stat
                    label="Dana masuk"
                    :value="'Rp '.number_format(max(0, $summary['total_payments'] - $summary['total_reversals']), 2, ',', '.')"
                    note="Pembayaran angsuran dikurangi pembalikan"
                />
            </div>
        </x-core.card>

        <x-core.card title="Mutasi Dana Bank" description="Riwayat transfer dana keluar dan masuk pada rekening operasional.">
            <div class="bis-table-wrap max-h-[34rem] overflow-y-auto">
                <table class="bis-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Referensi</th>
                            <th>Jenis</th>
                            <th>Arah</th>
                            <th class="text-end">Nominal</th>
                            <th class="text-end">Saldo Setelah</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($summary['mutations'] as $mutation)
                            <tr>
                                <td class="whitespace-nowrap text-bis-muted-foreground">
                                    {{ $mutation['transferred_at'] ? \Illuminate\Support\Carbon::parse($mutation['transferred_at'])->format('d M Y H:i') : '-' }}
                                </td>
                                <td class="font-mono text-xs font-medium">{{ $mutation['reference'] }}</td>
                                <td>{{ $mutation['type_label'] }}</td>
                                <td>
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                        'bg-emerald-50 text-emerald-700' => $mutation['direction'] === 'out',
                                        'bg-amber-50 text-amber-700' => $mutation['direction'] === 'in',
                                    ])>
                                        {{ $mutation['direction_label'] }}
                                    </span>
                                </td>
                                <td class="bis-num">Rp {{ number_format($mutation['amount'], 2, ',', '.') }}</td>
                                <td class="bis-num">
                                    {{ $mutation['bank_balance_after'] !== null ? 'Rp '.number_format($mutation['bank_balance_after'], 2, ',', '.') : '-' }}
                                </td>
                                <td class="text-bis-muted-foreground">{{ $mutation['description'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-bis-muted-foreground">
                                    Belum ada mutasi dana bank.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-core.card>
    </div>
</x-filament-panels::page>
