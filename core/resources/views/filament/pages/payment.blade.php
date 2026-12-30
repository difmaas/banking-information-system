<x-filament-panels::page>
    @php($bank = $this->bankInfo())

    <div class="bis-page">
        <x-core.card
            title="Dana Bank"
            description="{{ $bank['name'] }} · {{ $bank['bank_name'] }} · Rekening {{ $bank['account_number'] }}"
        >
            <div class="grid gap-3 sm:grid-cols-3">
                <x-core.stat
                    label="Dana bank tersedia"
                    :value="'Rp '.number_format($bank['balance'], 2, ',', '.')"
                    note="Saldo rekening operasional bank"
                />
                <x-core.stat
                    label="Sumber Pembayaran"
                    value="Rekening Nasabah"
                    note="Pembayaran mengurangi saldo rekening nasabah"
                />
                <x-core.stat
                    label="Top Up"
                    value="Tambah Saldo"
                    note="Gunakan aksi Top Up Rekening bila saldo nasabah kurang"
                />
            </div>
        </x-core.card>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
