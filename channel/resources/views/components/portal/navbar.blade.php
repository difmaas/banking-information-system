@php
    $user = auth()->user();
    $navigation = [
        ['label' => __('Beranda'), 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
        ['label' => __('Rekening'), 'href' => route('customer.account'), 'active' => request()->routeIs('customer.account')],
        ['label' => __('Pinjaman'), 'href' => route('customer.loans'), 'active' => request()->routeIs('customer.loans', 'customer.loans.create')],
        ['label' => __('Angsuran'), 'href' => route('customer.installments'), 'active' => request()->routeIs('customer.installments')],
        ['label' => __('Pembayaran'), 'href' => route('customer.payments'), 'active' => request()->routeIs('customer.payments', 'customer.payments.receipt')],
        ['label' => __('Riwayat Kredit'), 'href' => route('customer.credit-history'), 'active' => request()->routeIs('customer.credit-history')],
    ];
    $settingsActive = request()->routeIs('security.edit', 'customer.profile', 'customer.documents');
@endphp

<header data-slot="portal-navbar" class="sticky top-3 z-40 w-full px-4 sm:top-4 sm:px-6">
    <div class="mx-auto flex h-16 w-full max-w-5xl items-center gap-2 rounded-2xl border-[1.5px] border-foreground bg-card px-3 shadow sm:gap-3 sm:px-4">
        <a href="{{ route('dashboard') }}" wire:navigate class="flex shrink-0 items-center rounded-xl outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
            <x-portal.brand />
        </a>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="{{ __('Navigasi utama') }}">
            @foreach ($navigation as $item)
                <a
                    href="{{ $item['href'] }}"
                    wire:navigate
                    @if ($item['active']) aria-current="page" @endif
                    @class([
                        'inline-flex h-9 items-center rounded-full px-3.5 text-sm font-semibold transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                        'border-[1.5px] border-foreground bg-brand-lime text-foreground shadow-sm' => $item['active'],
                        'text-muted-foreground hover:bg-muted hover:text-foreground' => ! $item['active'],
                    ])
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="ms-auto flex items-center gap-2">
            <x-ui.button
                href="{{ route('customer.profile') }}"
                variant="ghost"
                size="icon"
                :aria-label="__('Pengaturan')"
                :aria-current="$settingsActive ? 'page' : null"
                :class="'rounded-full '.($settingsActive ? 'border-foreground bg-brand-lime text-foreground shadow-sm hover:bg-brand-lime hover:text-foreground' : '')"
                wire:navigate
            >
                <x-lucide-settings />
            </x-ui.button>

            <x-ui.dropdown-menu class="hidden lg:contents">
                <x-ui.dropdown-menu-trigger>
                    <x-ui.button variant="ghost" size="icon" class="rounded-full" :aria-label="__('Menu akun')">
                        <x-ui.avatar>
                            <x-ui.avatar-fallback>{{ $user->initials() }}</x-ui.avatar-fallback>
                        </x-ui.avatar>
                    </x-ui.button>
                </x-ui.dropdown-menu-trigger>

                <x-ui.dropdown-menu-content align="end" class="min-w-64">
                    <div class="flex items-center gap-3 px-2 py-2">
                        <x-ui.avatar class="size-10">
                            <x-ui.avatar-fallback>{{ $user->initials() }}</x-ui.avatar-fallback>
                        </x-ui.avatar>

                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold">{{ $user->name }}</p>
                            <p class="truncate text-xs text-muted-foreground">{{ $user->email }}</p>
                        </div>
                    </div>

                    <x-ui.dropdown-menu-separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <x-ui.dropdown-menu-item type="submit" data-test="logout-button">
                            {{ __('Keluar') }}
                        </x-ui.dropdown-menu-item>
                    </form>
                </x-ui.dropdown-menu-content>
            </x-ui.dropdown-menu>

            <button
                type="button"
                x-data
                x-on:click="$dispatch('open-sheet-portal-nav')"
                class="inline-flex size-10 items-center justify-center rounded-xl border-[1.5px] border-foreground bg-card text-foreground shadow-sm transition-colors outline-none hover:bg-brand-lime focus-visible:ring-[3px] focus-visible:ring-ring/50 lg:hidden"
                aria-label="{{ __('Buka menu navigasi') }}"
                aria-haspopup="dialog"
            >
                <x-lucide-menu class="size-5" />
            </button>
        </div>
    </div>

    <x-ui.sheet id="portal-nav">
        <x-ui.sheet-content side="right" class="w-full gap-0 p-0 sm:max-w-sm">
            <x-ui.sheet-header class="border-b-[1.5px] border-foreground p-5 pe-12">
                <div class="flex items-center gap-2.5">
                    <x-portal.brand />
                    <x-ui.sheet-description class="sr-only">{{ __('Portal Nasabah') }}</x-ui.sheet-description>
                </div>
            </x-ui.sheet-header>

            <div class="flex-1 overflow-y-auto px-3 py-4">
                <p class="portal-label px-3 pb-2">{{ __('Menu Utama') }}</p>
                <nav class="space-y-1.5" aria-label="{{ __('Navigasi seluler') }}">
                    @foreach ($navigation as $item)
                        <a
                            href="{{ $item['href'] }}"
                            wire:navigate
                            x-on:click="$dispatch('close-sheet-portal-nav')"
                            @if ($item['active']) aria-current="page" @endif
                            @class([
                                'flex items-center justify-between rounded-xl border-[1.5px] px-3.5 py-3 text-sm font-bold transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                'border-foreground bg-brand-lime text-foreground shadow-sm' => $item['active'],
                                'border-transparent text-foreground hover:border-foreground hover:bg-muted' => ! $item['active'],
                            ])
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="my-4 border-t-[1.5px] border-dashed border-border"></div>

                <a
                    href="{{ route('customer.profile') }}"
                    wire:navigate
                    x-on:click="$dispatch('close-sheet-portal-nav')"
                    @if ($settingsActive) aria-current="page" @endif
                    @class([
                        'flex items-center justify-between rounded-xl border-[1.5px] px-3.5 py-3 text-sm font-bold transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                        'border-foreground bg-brand-lime text-foreground shadow-sm' => $settingsActive,
                        'border-transparent text-foreground hover:border-foreground hover:bg-muted' => ! $settingsActive,
                    ])
                >
                    {{ __('Pengaturan') }}
                </a>
            </div>

            <x-ui.sheet-footer class="border-t-[1.5px] border-foreground p-4">
                <div class="flex items-center gap-3 px-1 pb-2">
                    <x-ui.avatar class="size-10">
                        <x-ui.avatar-fallback>{{ $user->initials() }}</x-ui.avatar-fallback>
                    </x-ui.avatar>

                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold">{{ $user->name }}</p>
                        <p class="truncate text-xs text-muted-foreground">{{ $user->email }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <x-ui.button type="submit" variant="outline" class="w-full" data-test="logout-button">
                        {{ __('Keluar') }}
                    </x-ui.button>
                </form>
            </x-ui.sheet-footer>
        </x-ui.sheet-content>
    </x-ui.sheet>
</header>
