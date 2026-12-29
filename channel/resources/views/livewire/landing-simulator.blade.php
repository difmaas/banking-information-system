<div class="relative space-y-4 overflow-hidden rounded-3xl border-[1.5px] border-foreground bg-card p-4 text-foreground shadow-lg sm:p-5">
    <span wire:loading.delay class="absolute right-4 top-4 z-10 inline-flex items-center gap-1.5 rounded-full border-[1.5px] border-foreground bg-brand-sky px-2.5 py-1 text-[11px] font-bold shadow-sm">
        {{ __('Menghitung…') }}
    </span>

    @php
        $product = $this->product();
        $rate = rtrim(rtrim(number_format((float) ($product['interest_rate'] ?? 0), 2, ',', '.'), '0'), ',');
    @endphp

    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="portal-label">{{ __('Simulasi Angsuran') }}</p>
            <p class="mt-1 text-lg font-extrabold tracking-tight">{{ __('Hitung sebelum mengajukan') }}</p>
        </div>
        @if ($product !== null)
            <span class="inline-flex shrink-0 items-center rounded-full border-[1.5px] border-foreground bg-brand-lime px-2.5 py-1 text-[11px] font-bold shadow-sm">
                {{ __('Bunga :rate%', ['rate' => $rate]) }}
            </span>
        @endif
    </div>

    @if ($products === [])
        <p role="status" class="rounded-2xl border-[1.5px] border-dashed border-foreground/25 bg-muted/50 px-4 py-3 text-xs font-medium text-muted-foreground">
            {{ $simulationError }}
        </p>
    @else
        <div class="space-y-3">
            @if (count($products) > 1)
                <x-ui.field>
                    <x-ui.field-label for="landing_product_id">{{ __('Produk Kredit') }}</x-ui.field-label>
                    <x-ui.select native id="landing_product_id" wire:model.live="productId">
                        @foreach ($products as $item)
                            <option wire:key="landing-product-{{ $item['id'] }}" value="{{ $item['id'] }}">{{ $item['name'] }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
            @else
                <p class="text-xs font-semibold text-muted-foreground">
                    {{ __('Produk') }}: <span class="font-extrabold text-foreground">{{ $product['name'] ?? '-' }}</span>
                </p>
            @endif

            <x-ui.field>
                <x-ui.field-label for="landing_amount">{{ __('Nominal Pinjaman') }}</x-ui.field-label>
                <x-ui.input
                    id="landing_amount"
                    wire:model.live.debounce.400ms="amount"
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    placeholder="10000000"
                >
                    <x-slot:leading><span class="text-xs font-bold">Rp</span></x-slot:leading>
                </x-ui.input>
            </x-ui.field>

            @if ($this->amountPresets() !== [])
                <div class="flex flex-wrap gap-1.5" aria-label="{{ __('Pilih nominal cepat') }}">
                    @foreach ($this->amountPresets() as $preset)
                        @php($activePreset = (int) preg_replace('/\D+/', '', $amount) === $preset)
                        <button
                            type="button"
                            wire:key="landing-amount-{{ $preset }}"
                            wire:click="setAmount({{ $preset }})"
                            aria-pressed="{{ $activePreset ? 'true' : 'false' }}"
                            @class([
                                'inline-flex h-8 items-center rounded-full border-[1.5px] px-3 text-xs font-bold transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                'border-foreground bg-brand-lime text-foreground shadow-sm' => $activePreset,
                                'border-foreground/20 bg-muted/60 text-foreground hover:border-foreground' => ! $activePreset,
                            ])
                        >
                            Rp {{ number_format($preset / 1_000_000, 0) }} jt
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="space-y-2">
                <p class="text-sm font-bold">{{ __('Tenor') }}</p>
                <div class="flex flex-wrap gap-1.5" aria-label="{{ __('Pilih tenor') }}">
                    @foreach ($this->tenorOptions() as $tenor)
                        <button
                            type="button"
                            wire:key="landing-tenor-{{ $tenor }}"
                            wire:click="setTenor({{ $tenor }})"
                            aria-pressed="{{ $tenorMonths === $tenor ? 'true' : 'false' }}"
                            @class([
                                'inline-flex h-8 items-center rounded-full border-[1.5px] px-3 text-xs font-bold transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                'border-foreground bg-brand-lime text-foreground shadow-sm' => $tenorMonths === $tenor,
                                'border-foreground/20 bg-muted/60 text-foreground hover:border-foreground' => $tenorMonths !== $tenor,
                            ])
                        >
                            {{ $tenor }} {{ __('bln') }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div wire:loading.class="opacity-60" class="space-y-3 transition-opacity">
            @if ($simulation !== [])
                <div class="rounded-2xl border-[1.5px] border-foreground bg-brand-lime p-4 text-foreground shadow-sm">
                    <p class="portal-label text-foreground/60">{{ __('Angsuran per bulan') }}</p>
                    <p class="mt-1 text-3xl font-extrabold tracking-tight">
                        Rp {{ number_format((float) $simulation['monthly_installment']) }}
                    </p>
                    <p class="mt-1 text-xs font-semibold text-foreground/70">
                        {{ __('Selama :tenor bulan', ['tenor' => $simulation['tenor_months'] ?? $tenorMonths]) }}
                        · {{ __('Bunga :rate%/bulan', ['rate' => $rate]) }}
                    </p>
                </div>

                <dl class="grid grid-cols-2 gap-2 text-sm">
                    <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 px-3.5 py-3">
                        <dt class="text-[11px] font-bold uppercase tracking-[0.08em] text-muted-foreground">{{ __('Total bunga') }}</dt>
                        <dd class="mt-1 text-sm font-extrabold tracking-tight">Rp {{ number_format((float) $simulation['total_interest']) }}</dd>
                    </div>
                    <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 px-3.5 py-3">
                        <dt class="text-[11px] font-bold uppercase tracking-[0.08em] text-muted-foreground">{{ __('Total bayar') }}</dt>
                        <dd class="mt-1 text-sm font-extrabold tracking-tight">Rp {{ number_format((float) $simulation['total_payment']) }}</dd>
                    </div>
                </dl>
            @elseif ($simulationError !== '')
                <p role="status" class="rounded-2xl border-[1.5px] border-dashed border-foreground/25 bg-muted/50 px-4 py-3 text-xs font-medium text-muted-foreground">
                    {{ $simulationError }}
                </p>
            @endif
        </div>

        <div class="space-y-2 border-t-[1.5px] border-dashed border-border pt-4">
            @auth
                <x-ui.button href="{{ route('customer.loans.create') }}" class="w-full" wire:navigate>
                    {{ __('Ajukan Kredit Sekarang') }}
                    <x-lucide-arrow-right class="size-4" />
                </x-ui.button>
            @else
                <x-ui.button href="{{ route('register') }}" class="w-full" wire:navigate>
                    {{ __('Mulai Pengajuan') }}
                    <x-lucide-arrow-right class="size-4" />
                </x-ui.button>
                <p class="text-center text-xs font-medium text-muted-foreground">
                    {{ __('Sudah punya akun?') }}
                    <a href="{{ route('login') }}" wire:navigate class="font-bold text-foreground underline underline-offset-4 outline-none hover:text-foreground/80 focus-visible:ring-[3px] focus-visible:ring-ring/50">{{ __('Masuk') }}</a>
                </p>
            @endauth
            <p class="text-center text-[11px] font-medium leading-4 text-muted-foreground">
                {{ __('Simulasi bersifat estimasi dan bukan penawaran kredit.') }}
            </p>
        </div>
    @endif
</div>
