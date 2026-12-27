<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-background text-foreground antialiased">
        <div class="grid min-h-svh lg:grid-cols-[1.05fr_1fr]">
            <aside class="relative m-4 mr-0 hidden flex-col justify-between overflow-hidden rounded-3xl border-[1.5px] border-foreground p-10 text-white shadow lg:flex" style="background-image: linear-gradient(135deg, #0b0f19 0%, #1e293b 100%)">
                <span aria-hidden="true" class="pointer-events-none absolute -right-20 -top-16 size-64 rounded-full border-[28px] border-white/5"></span>
                <span aria-hidden="true" class="pointer-events-none absolute right-16 top-40 size-16 rounded-full bg-brand-lime/15"></span>
                <span aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-10 size-56 rounded-full border-[22px] border-white/5"></span>

                <a href="{{ route('home') }}" wire:navigate class="relative flex w-fit items-center rounded-xl outline-none focus-visible:ring-[3px] focus-visible:ring-white/40">
                    <x-portal.brand :on-dark="true" />
                </a>

                <div class="relative mt-auto max-w-lg border-t border-white/15 pt-8">
                    <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-lime">
                        {{ __('Portal Nasabah') }}
                    </span>
                    <h1 class="mt-5 text-4xl font-extrabold leading-[1.1] tracking-tight">
                        {{ __('Kelola kredit dan angsuran dalam satu tempat.') }}
                    </h1>
                    <p class="mt-4 max-w-md text-sm leading-6 text-white/70">
                        {{ __('Pantau pinjaman, jadwal angsuran, riwayat pembayaran, dan dokumen persyaratan tanpa harus datang ke kantor cabang.') }}
                    </p>

                    <div class="mt-8 grid grid-cols-2 gap-3">
                        <div class="rounded-2xl border-[1.5px] border-foreground bg-brand-lime p-4 text-foreground shadow-sm">
                            <p class="text-xs font-bold uppercase tracking-wider text-foreground/60">{{ __('Pinjaman') }}</p>
                            <p class="mt-2 text-sm font-bold">{{ __('Simulasi & pengajuan') }}</p>
                        </div>
                        <div class="rounded-2xl border-[1.5px] border-foreground bg-brand-sky p-4 text-foreground shadow-sm">
                            <p class="text-xs font-bold uppercase tracking-wider text-foreground/60">{{ __('Angsuran') }}</p>
                            <p class="mt-2 text-sm font-bold">{{ __('Jadwal & bukti bayar') }}</p>
                        </div>
                    </div>
                </div>

                <p class="relative mt-10 text-xs font-medium text-white/50">© {{ now()->year }} BIS · Banking Information System</p>
            </aside>

            <div class="flex min-h-svh flex-col justify-center p-5 sm:p-10 lg:p-14">
                <div class="relative mb-6 overflow-hidden rounded-3xl border-[1.5px] border-foreground p-6 text-white shadow-sm lg:hidden" style="background-image: linear-gradient(135deg, #0b0f19 0%, #1e293b 100%)">
                    <span aria-hidden="true" class="pointer-events-none absolute -right-10 -top-10 size-32 rounded-full border-[18px] border-white/5"></span>
                    <a href="{{ route('home') }}" wire:navigate class="relative flex w-fit items-center">
                        <x-portal.brand :on-dark="true" compact />
                    </a>
                    <p class="relative mt-5 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-lime">{{ __('Portal Nasabah') }}</p>
                    <p class="relative mt-1 text-xl font-extrabold leading-tight tracking-tight">{{ __('Kelola kredit dan angsuran Anda.') }}</p>
                </div>

                <div class="mx-auto w-full max-w-md rounded-3xl border-[1.5px] border-foreground bg-card p-6 shadow sm:p-8">
                    {{ $slot }}
                </div>
            </div>
        </div>

        <x-ui.sonner />
        <x-ui.sonner-flash />
    </body>
</html>
