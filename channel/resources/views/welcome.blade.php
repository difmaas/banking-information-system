<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'BIS') }} · {{ __('Portal Nasabah') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-background text-foreground antialiased">
        <header class="sticky top-3 z-40 w-full px-4 sm:top-4 sm:px-6">
            <div class="mx-auto flex h-16 w-full max-w-5xl items-center justify-between gap-3 rounded-2xl border-[1.5px] border-foreground bg-card px-3 shadow sm:px-4">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center rounded-xl outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                    <x-portal.brand />
                </a>

                <nav class="hidden items-center gap-1 md:flex" aria-label="{{ __('Navigasi landing page') }}">
                    <a href="#simulasi" class="rounded-full px-3 py-1.5 text-sm font-semibold text-muted-foreground transition-colors hover:bg-accent hover:text-foreground">{{ __('Simulasi') }}</a>
                    <a href="#fitur" class="rounded-full px-3 py-1.5 text-sm font-semibold text-muted-foreground transition-colors hover:bg-accent hover:text-foreground">{{ __('Fitur') }}</a>
                    <a href="#cara-kerja" class="rounded-full px-3 py-1.5 text-sm font-semibold text-muted-foreground transition-colors hover:bg-accent hover:text-foreground">{{ __('Cara Kerja') }}</a>
                    <a href="#keamanan" class="rounded-full px-3 py-1.5 text-sm font-semibold text-muted-foreground transition-colors hover:bg-accent hover:text-foreground">{{ __('Keamanan') }}</a>
                    <a href="#faq" class="rounded-full px-3 py-1.5 text-sm font-semibold text-muted-foreground transition-colors hover:bg-accent hover:text-foreground">{{ __('FAQ') }}</a>
                </nav>

                <nav class="flex shrink-0 items-center gap-2">
                    @auth
                        <x-ui.button href="{{ route('dashboard') }}" size="sm" wire:navigate>
                            {{ __('Beranda') }}
                        </x-ui.button>
                    @else
                        <x-ui.button href="{{ route('login') }}" variant="ghost" size="sm" wire:navigate>
                            {{ __('Masuk') }}
                        </x-ui.button>
                        @if (Route::has('register'))
                            <x-ui.button href="{{ route('register') }}" size="sm" wire:navigate>
                                {{ __('Daftar') }}
                            </x-ui.button>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-5xl space-y-16 px-5 pb-16 pt-8 sm:space-y-20 sm:px-8 sm:pt-10">
            <section class="portal-hero p-6 sm:p-10">
                <span aria-hidden="true" class="pointer-events-none absolute -right-24 -top-28 size-80 rounded-full border-[34px] border-white/5"></span>
                <span aria-hidden="true" class="pointer-events-none absolute right-64 top-20 size-16 rounded-full bg-brand-lime/15"></span>
                <span aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-16 size-64 rounded-full border-[26px] border-white/5"></span>

                <div class="relative grid items-center gap-10 lg:grid-cols-[1.15fr_1fr]">
                    <div>
                        <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-lime">
                            {{ __('Portal Nasabah') }}
                        </span>
                        <h1 class="mt-5 text-3xl font-extrabold leading-[1.08] tracking-tight sm:text-5xl">
                            {{ __('Kelola kredit dan angsuran tanpa ribet.') }}
                        </h1>
                        <p class="mt-4 max-w-lg text-sm leading-6 text-white/70 sm:text-base sm:leading-7">
                            {{ __('Pantau sisa pinjaman, jadwal angsuran, riwayat pembayaran, dan dokumen persyaratan dalam satu tempat.') }}
                        </p>

                        <div class="mt-8 flex flex-wrap gap-3">
                            @auth
                                <x-ui.button href="{{ route('dashboard') }}" class="bg-brand-lime text-foreground hover:bg-brand-lime/90" wire:navigate>
                                    {{ __('Buka Beranda') }}
                                    <span aria-hidden="true">→</span>
                                </x-ui.button>
                            @else
                                <x-ui.button href="{{ route('login') }}" class="bg-brand-lime text-foreground hover:bg-brand-lime/90" wire:navigate>
                                    {{ __('Masuk ke Portal') }}
                                    <span aria-hidden="true">→</span>
                                </x-ui.button>
                                @if (Route::has('register'))
                                    <x-ui.button href="{{ route('register') }}" variant="outline" class="border-white/25 bg-white/10 text-white hover:border-white/50 hover:bg-white/15 hover:text-white" wire:navigate>
                                        {{ __('Daftar Nasabah Baru') }}
                                    </x-ui.button>
                                @endif
                            @endauth
                        </div>

                        <a href="#simulasi" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-brand-lime underline-offset-4 outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-brand-lime/50">
                            <x-lucide-calculator class="size-4" />
                            {{ __('Coba simulasi angsuran') }}
                            <x-lucide-arrow-down class="size-3.5" />
                        </a>

                        <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-semibold text-white/70">
                            <span class="inline-flex items-center gap-1.5">
                                <x-lucide-shield-check class="size-4 text-brand-lime" />
                                {{ __('Akses aman terenkripsi') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <x-lucide-lock class="size-4 text-brand-lime" />
                                {{ __('Verifikasi OTP') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <x-lucide-database class="size-4 text-brand-lime" />
                                {{ __('Data mengikuti core banking') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <x-lucide-smartphone class="size-4 text-brand-lime" />
                                {{ __('Nyaman di ponsel & desktop') }}
                            </span>
                        </div>
                    </div>

                    <div id="simulasi" class="relative scroll-mt-28">
                        <livewire:landing-simulator />
                    </div>
                </div>
            </section>

            <section aria-label="{{ __('Ringkasan layanan') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border-[1.5px] border-foreground bg-brand-lime p-4 text-foreground shadow-sm">
                    <p class="text-3xl font-black tracking-tight">4</p>
                    <p class="mt-1 text-xs font-bold">{{ __('Layanan inti dalam satu portal') }}</p>
                </div>
                <div class="rounded-2xl border-[1.5px] border-foreground bg-card p-4 shadow-sm">
                    <p class="text-3xl font-black tracking-tight">24/7</p>
                    <p class="mt-1 text-xs font-bold">{{ __('Akses kapan pun Anda butuh') }}</p>
                </div>
                <div class="rounded-2xl border-[1.5px] border-foreground bg-brand-sky p-4 text-foreground shadow-sm">
                    <p class="text-3xl font-black tracking-tight">6</p>
                    <p class="mt-1 text-xs font-bold">{{ __('Kode sekali pakai untuk konfirmasi transaksi') }}</p>
                </div>
                <div class="rounded-2xl border-[1.5px] border-foreground bg-brand-pink p-4 text-foreground shadow-sm">
                    <p class="text-3xl font-black tracking-tight">1</p>
                    <p class="mt-1 text-xs font-bold">{{ __('Portal untuk semua kewajiban kredit') }}</p>
                </div>
            </section>

            <section id="fitur" class="scroll-mt-28 space-y-5">
                <div class="max-w-2xl">
                    <p class="portal-label">{{ __('Fitur Utama') }}</p>
                    <h2 class="portal-section-title mt-1">{{ __('Semua kebutuhan kredit Anda') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-muted-foreground">
                        {{ __('Dari simulasi pengajuan hingga bukti pembayaran, semuanya tersedia dalam antarmuka yang jelas dan mudah dipahami.') }}
                    </p>
                </div>

                <div class="grid gap-5 lg:grid-cols-6">
                    <div class="rounded-3xl border-[1.5px] border-foreground bg-card p-6 shadow lg:col-span-3">
                        <span class="flex size-11 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-lime text-foreground">
                            <x-lucide-banknote class="size-5" />
                        </span>
                        <p class="mt-4 text-base font-extrabold">{{ __('Pinjaman') }}</p>
                        <p class="mt-2 text-sm leading-6 text-muted-foreground">
                            {{ __('Ajukan kredit baru dan lihat simulasi angsuran sebelum mengirim pengajuan.') }}
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="rounded-full border-[1.5px] border-foreground/15 bg-muted px-2.5 py-1 text-[11px] font-bold">{{ __('Simulasi angsuran') }}</span>
                            <span class="rounded-full border-[1.5px] border-foreground/15 bg-muted px-2.5 py-1 text-[11px] font-bold">{{ __('Pengajuan online') }}</span>
                        </div>
                    </div>

                    <div class="rounded-3xl border-[1.5px] border-foreground bg-card p-6 shadow lg:col-span-3">
                        <span class="flex size-11 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-sky text-foreground">
                            <x-lucide-calendar-days class="size-5" />
                        </span>
                        <p class="mt-4 text-base font-extrabold">{{ __('Angsuran') }}</p>
                        <p class="mt-2 text-sm leading-6 text-muted-foreground">
                            {{ __('Cek jatuh tempo, nominal angsuran, dan status pembayaran tiap bulan.') }}
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="rounded-full border-[1.5px] border-foreground/15 bg-muted px-2.5 py-1 text-[11px] font-bold">{{ __('Jadwal terdekat') }}</span>
                            <span class="rounded-full border-[1.5px] border-foreground/15 bg-muted px-2.5 py-1 text-[11px] font-bold">{{ __('Status lunas') }}</span>
                        </div>
                    </div>

                    <div class="rounded-3xl border-[1.5px] border-foreground bg-card p-6 shadow lg:col-span-2">
                        <span class="flex size-11 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-pink text-foreground">
                            <x-lucide-file-text class="size-5" />
                        </span>
                        <p class="mt-4 text-base font-extrabold">{{ __('Dokumen') }}</p>
                        <p class="mt-2 text-sm leading-6 text-muted-foreground">
                            {{ __('Unggah berkas persyaratan dan unduh bukti pembayaran yang tercatat.') }}
                        </p>
                    </div>

                    <div class="rounded-3xl border-[1.5px] border-foreground bg-card p-6 shadow lg:col-span-2">
                        <span class="flex size-11 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-blue text-white">
                            <x-lucide-history class="size-5" />
                        </span>
                        <p class="mt-4 text-base font-extrabold">{{ __('Riwayat Kredit') }}</p>
                        <p class="mt-2 text-sm leading-6 text-muted-foreground">
                            {{ __('Lihat rekam jejak pinjaman Anda di lembaga keuangan dalam satu tampilan.') }}
                        </p>
                    </div>

                    <div class="rounded-3xl border-[1.5px] border-foreground bg-card p-6 shadow lg:col-span-2">
                        <span class="flex size-11 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-muted text-foreground">
                            <x-lucide-user-round class="size-5" />
                        </span>
                        <p class="mt-4 text-base font-extrabold">{{ __('Profil Nasabah') }}</p>
                        <p class="mt-2 text-sm leading-6 text-muted-foreground">
                            {{ __('Perbarui data diri, kontak, pekerjaan, dan penghasilan kapan saja.') }}
                        </p>
                    </div>
                </div>
            </section>

            <section id="cara-kerja" class="scroll-mt-28 space-y-5">
                <div class="max-w-2xl">
                    <p class="portal-label">{{ __('Cara Kerja') }}</p>
                    <h2 class="portal-section-title mt-1">{{ __('Tiga langkah mulai dari daftar sampai pantau angsuran') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-muted-foreground">
                        {{ __('Proses dirancang sederhana agar Anda bisa fokus pada rencana keuangan, bukan urusan administrasi.') }}
                    </p>
                </div>

                <div class="grid gap-5 md:grid-cols-3">
                    <div class="relative rounded-3xl border-[1.5px] border-foreground bg-card p-6 shadow">
                        <span class="flex size-12 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-lime text-lg font-black text-foreground shadow-sm">01</span>
                        <p class="mt-5 text-base font-extrabold">{{ __('Daftar akun') }}</p>
                        <p class="mt-2 text-sm leading-6 text-muted-foreground">
                            {{ __('Isi data diri, NIK, nomor HP, dan email. Buat kata sandi untuk mulai mengakses portal.') }}
                        </p>
                        <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-foreground">
                            <x-lucide-user-round class="size-4" />
                            {{ __('Akun nasabah aktif') }}
                        </span>
                    </div>

                    <div class="relative rounded-3xl border-[1.5px] border-foreground bg-card p-6 shadow">
                        <span class="flex size-12 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-sky text-lg font-black text-foreground shadow-sm">02</span>
                        <p class="mt-5 text-base font-extrabold">{{ __('Lengkapi profil & dokumen') }}</p>
                        <p class="mt-2 text-sm leading-6 text-muted-foreground">
                            {{ __('Unggah KTP, Kartu Keluarga, dan slip gaji. Lengkapi pekerjaan serta penghasilan bulanan.') }}
                        </p>
                        <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-foreground">
                            <x-lucide-file-check class="size-4" />
                            {{ __('Dokumen siap diajukan') }}
                        </span>
                    </div>

                    <div class="relative rounded-3xl border-[1.5px] border-foreground bg-card p-6 shadow">
                        <span class="flex size-12 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-pink text-lg font-black text-foreground shadow-sm">03</span>
                        <p class="mt-5 text-base font-extrabold">{{ __('Ajukan & pantau') }}</p>
                        <p class="mt-2 text-sm leading-6 text-muted-foreground">
                            {{ __('Hitung simulasi, kirim pengajuan, lalu pantau status pinjaman dan jadwal angsuran Anda.') }}
                        </p>
                        <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-foreground">
                            <x-lucide-list-checks class="size-4" />
                            {{ __('Status real-time') }}
                        </span>
                    </div>
                </div>
            </section>

            <section id="keamanan" class="scroll-mt-28 grid gap-5 lg:grid-cols-2">
                <div class="portal-hero flex flex-col justify-between p-6 sm:p-8">
                    <span aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 size-56 rounded-full border-[26px] border-white/5"></span>
                    <div class="relative">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-lime">
                            <x-lucide-shield-check class="size-3.5" />
                            {{ __('Keamanan') }}
                        </span>
                        <h2 class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-white sm:text-3xl">
                            {{ __('Dibangun untuk menjaga data dan transaksi Anda.') }}
                        </h2>
                        <p class="mt-3 text-sm leading-6 text-white/70">
                            {{ __('Setiap akses ke data nasabah dilindungi berlapis, mulai dari kata sandi, verifikasi kode OTP, hingga penguncian sesi otomatis.') }}
                        </p>
                    </div>

                    <ul class="relative mt-8 space-y-3 text-sm font-semibold text-white/85">
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border border-foreground bg-brand-lime text-foreground">
                                <x-lucide-check class="size-3" />
                            </span>
                            {{ __('Konfirmasi kode OTP untuk pengajuan dan transaksi penting.') }}
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border border-foreground bg-brand-lime text-foreground">
                                <x-lucide-check class="size-3" />
                            </span>
                            {{ __('Sesi terkunci otomatis saat perangkat ditinggalkan.') }}
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border border-foreground bg-brand-lime text-foreground">
                                <x-lucide-check class="size-3" />
                            </span>
                            {{ __('Data kewajiban mengikuti catatan core banking.') }}
                        </li>
                    </ul>
                </div>

                <div class="rounded-3xl border-[1.5px] border-foreground bg-card p-6 shadow sm:p-8">
                    <p class="portal-label">{{ __('Kontrol Keamanan') }}</p>
                    <h3 class="mt-1 text-xl font-extrabold tracking-tight">{{ __('Perlindungan di setiap langkah') }}</h3>

                    <div class="mt-5 space-y-3">
                        <div class="flex items-start gap-3 rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 p-4">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl border-[1.5px] border-foreground bg-brand-lime text-foreground">
                                <x-lucide-lock-keyhole class="size-5" />
                            </span>
                            <div>
                                <p class="text-sm font-extrabold">{{ __('Verifikasi kode OTP 6 digit') }}</p>
                                <p class="mt-1 text-xs leading-5 text-muted-foreground">{{ __('Diperlukan saat masuk, mengirim pengajuan kredit, dan mengonfirmasi transaksi.') }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 p-4">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl border-[1.5px] border-foreground bg-brand-sky text-foreground">
                                <x-lucide-clock class="size-5" />
                            </span>
                            <div>
                                <p class="text-sm font-extrabold">{{ __('Sesi terkunci otomatis') }}</p>
                                <p class="mt-1 text-xs leading-5 text-muted-foreground">{{ __('Portal mengunci tampilan setelah tidak ada aktivitas agar data tetap aman.') }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 rounded-2xl border-[1.5px] border-foreground/15 bg-muted/60 p-4">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl border-[1.5px] border-foreground bg-brand-pink text-foreground">
                                <x-lucide-shield class="size-5" />
                            </span>
                            <div>
                                <p class="text-sm font-extrabold">{{ __('Koneksi terenkripsi') }}</p>
                                <p class="mt-1 text-xs leading-5 text-muted-foreground">{{ __('Kata sandi, kode OTP, dan data pribadi dikirim melalui koneksi yang aman.') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 flex items-start gap-2.5 rounded-2xl border-[1.5px] border-dashed border-foreground/25 p-4 text-xs font-medium leading-5 text-muted-foreground">
                        <x-lucide-circle-help class="mt-0.5 size-4 shrink-0 text-foreground" />
                        <p>{{ __('Jangan pernah membagikan kata sandi atau kode OTP kepada siapa pun, termasuk petugas kami.') }}</p>
                    </div>
                </div>
            </section>

            <section id="faq" class="scroll-mt-28 grid gap-5 lg:grid-cols-[0.85fr_1.15fr]">
                <div>
                    <p class="portal-label">{{ __('FAQ') }}</p>
                    <h2 class="portal-section-title mt-1">{{ __('Pertanyaan yang sering diajukan') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-muted-foreground">
                        {{ __('Belum menemukan jawabannya? Silakan masuk ke portal atau hubungi petugas resmi kami.') }}
                    </p>
                </div>

                <div class="space-y-3">
                    <details open class="group rounded-2xl border-[1.5px] border-foreground bg-card shadow-sm">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-sm font-extrabold outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                            {{ __('Apa itu BIS Portal Nasabah?') }}
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg border-[1.5px] border-foreground bg-brand-lime">
                                <x-lucide-plus class="size-4" />
                            </span>
                        </summary>
                        <p class="border-t-[1.5px] border-dashed border-border px-5 py-4 text-sm leading-6 text-muted-foreground">
                            {{ __('Portal nasabah untuk memantau pinjaman, jadwal angsuran, riwayat pembayaran, riwayat kredit, dan dokumen persyaratan dalam satu tempat.') }}
                        </p>
                    </details>

                    <details class="group rounded-2xl border-[1.5px] border-foreground bg-card shadow-sm">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-sm font-extrabold outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                            {{ __('Apakah simulasi angsuran di halaman ini mengikat?') }}
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg border-[1.5px] border-foreground bg-brand-lime">
                                <x-lucide-plus class="size-4" />
                            </span>
                        </summary>
                        <p class="border-t-[1.5px] border-dashed border-border px-5 py-4 text-sm leading-6 text-muted-foreground">
                            {{ __('Tidak. Simulasi hanya estimasi berdasarkan produk, nominal, dan tenor yang Anda pilih. Angka final mengikuti hasil analisis dan persetujuan kredit.') }}
                        </p>
                    </details>

                    <details class="group rounded-2xl border-[1.5px] border-foreground bg-card shadow-sm">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-sm font-extrabold outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                            {{ __('Bagaimana cara mengajukan kredit?') }}
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg border-[1.5px] border-foreground bg-brand-sky">
                                <x-lucide-plus class="size-4" />
                            </span>
                        </summary>
                        <p class="border-t-[1.5px] border-dashed border-border px-5 py-4 text-sm leading-6 text-muted-foreground">
                            {{ __('Masuk ke portal, pilih Pinjaman lalu Ajukan Kredit. Isi produk, nominal, tenor, dan tujuan, lihat simulasi angsuran, lalu kirim pengajuan dengan konfirmasi kode OTP.') }}
                        </p>
                    </details>

                    <details class="group rounded-2xl border-[1.5px] border-foreground bg-card shadow-sm">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-sm font-extrabold outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                            {{ __('Dokumen apa saja yang perlu disiapkan?') }}
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg border-[1.5px] border-foreground bg-brand-pink">
                                <x-lucide-plus class="size-4" />
                            </span>
                        </summary>
                        <p class="border-t-[1.5px] border-dashed border-border px-5 py-4 text-sm leading-6 text-muted-foreground">
                            {{ __('Siapkan KTP, Kartu Keluarga, dan slip gaji berformat PDF, JPG, atau PNG maksimal 2 MB per berkas. Semua dokumen diunggah melalui menu Dokumen.') }}
                        </p>
                    </details>

                    <details class="group rounded-2xl border-[1.5px] border-foreground bg-card shadow-sm">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-sm font-extrabold outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                            {{ __('Apakah data saya aman?') }}
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg border-[1.5px] border-foreground bg-brand-lime">
                                <x-lucide-plus class="size-4" />
                            </span>
                        </summary>
                        <p class="border-t-[1.5px] border-dashed border-border px-5 py-4 text-sm leading-6 text-muted-foreground">
                            {{ __('Ya. Portal menggunakan kata sandi, verifikasi kode OTP 6 digit, penguncian sesi otomatis, dan koneksi terenkripsi. Data kewajiban juga mengikuti catatan core banking.') }}
                        </p>
                    </details>
                </div>
            </section>

            <section class="portal-hero p-6 sm:p-10">
                <span aria-hidden="true" class="pointer-events-none absolute -right-20 -top-24 size-64 rounded-full border-[28px] border-white/5"></span>
                <span aria-hidden="true" class="pointer-events-none absolute bottom-6 right-24 size-12 rounded-full bg-brand-lime/15"></span>

                <div class="relative flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
                    <div class="max-w-xl">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-lime">
                            <x-lucide-sparkles class="size-3.5" />
                            {{ __('Mulai Sekarang') }}
                        </span>
                        <h2 class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl">
                            {{ __('Siap mengelola kredit Anda dengan lebih rapi?') }}
                        </h2>
                        <p class="mt-3 text-sm leading-6 text-white/70">
                            {{ __('Masuk ke portal nasabah atau daftar akun baru untuk mulai memantau pinjaman dan angsuran Anda.') }}
                        </p>
                    </div>

                    <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
                        @auth
                            <x-ui.button href="{{ route('dashboard') }}" class="bg-brand-lime text-foreground hover:bg-brand-lime/90" wire:navigate>
                                {{ __('Buka Beranda') }}
                                <x-lucide-arrow-right class="size-4" />
                            </x-ui.button>
                        @else
                            <x-ui.button href="{{ route('login') }}" class="bg-brand-lime text-foreground hover:bg-brand-lime/90" wire:navigate>
                                {{ __('Masuk ke Portal') }}
                                <x-lucide-arrow-right class="size-4" />
                            </x-ui.button>
                            @if (Route::has('register'))
                                <x-ui.button href="{{ route('register') }}" variant="outline" class="border-white/25 bg-white/10 text-white hover:border-white/50 hover:bg-white/15 hover:text-white" wire:navigate>
                                    {{ __('Daftar Nasabah Baru') }}
                                </x-ui.button>
                            @endif
                        @endauth
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t-[1.5px] border-foreground/10 pb-6 pt-10">
            <div class="mx-auto w-full max-w-5xl px-5 sm:px-8">
                <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-[1.4fr_0.8fr_0.8fr]">
                    <div>
                        <x-portal.brand />
                        <p class="mt-3 max-w-sm text-sm leading-6 text-muted-foreground">
                            {{ __('Portal nasabah untuk memantau pinjaman, angsuran, dokumen, dan riwayat kredit dalam satu tempat.') }}
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full border-[1.5px] border-foreground/15 bg-muted px-2.5 py-1 text-[11px] font-bold text-foreground">
                                <x-lucide-shield-check class="size-3.5" />
                                {{ __('Terenkripsi') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border-[1.5px] border-foreground/15 bg-muted px-2.5 py-1 text-[11px] font-bold text-foreground">
                                <x-lucide-lock class="size-3.5" />
                                {{ __('Verifikasi OTP') }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <p class="portal-label">{{ __('Jelajahi') }}</p>
                        <ul class="mt-3 space-y-2 text-sm font-semibold">
                            <li><a href="#simulasi" class="text-foreground hover:underline">{{ __('Simulasi') }}</a></li>
                            <li><a href="#fitur" class="text-foreground hover:underline">{{ __('Fitur') }}</a></li>
                            <li><a href="#cara-kerja" class="text-foreground hover:underline">{{ __('Cara Kerja') }}</a></li>
                            <li><a href="#keamanan" class="text-foreground hover:underline">{{ __('Keamanan') }}</a></li>
                            <li><a href="#faq" class="text-foreground hover:underline">{{ __('FAQ') }}</a></li>
                        </ul>
                    </div>

                    <div>
                        <p class="portal-label">{{ __('Akses Cepat') }}</p>
                        <ul class="mt-3 space-y-2 text-sm font-semibold">
                            @auth
                                <li><a href="{{ route('dashboard') }}" wire:navigate class="text-foreground hover:underline">{{ __('Beranda') }}</a></li>
                                <li><a href="{{ route('customer.loans') }}" wire:navigate class="text-foreground hover:underline">{{ __('Pinjaman') }}</a></li>
                                <li><a href="{{ route('customer.installments') }}" wire:navigate class="text-foreground hover:underline">{{ __('Angsuran') }}</a></li>
                            @else
                                <li><a href="{{ route('login') }}" wire:navigate class="text-foreground hover:underline">{{ __('Masuk') }}</a></li>
                                @if (Route::has('register'))
                                    <li><a href="{{ route('register') }}" wire:navigate class="text-foreground hover:underline">{{ __('Daftar Nasabah Baru') }}</a></li>
                                @endif
                            @endauth
                        </ul>
                    </div>
                </div>

                <div class="mt-10 flex flex-col gap-2 border-t-[1.5px] border-dashed border-border pt-5 text-xs font-medium text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                    <span class="font-bold text-foreground">© {{ now()->year }} BIS · {{ __('Portal Nasabah') }}</span>
                    <span>{{ __('Banking Information System') }}</span>
                </div>
            </div>
        </footer>

        <x-ui.sonner />
        <x-ui.sonner-flash />
    </body>
</html>
