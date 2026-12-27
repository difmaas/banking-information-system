<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-background text-foreground antialiased">
        <div class="flex min-h-screen flex-col">
            <x-portal.navbar />

            <main class="flex-1">
                <div class="mx-auto w-full max-w-5xl px-5 pb-16 pt-8 sm:px-8 sm:pt-10">
                    {{ $slot }}
                </div>
            </main>

            <footer class="border-t-[1.5px] border-foreground/10 py-6">
                <div class="mx-auto flex w-full max-w-5xl flex-wrap items-center justify-between gap-2 px-5 text-xs font-medium text-muted-foreground sm:px-8">
                    <span class="font-bold text-foreground">{{ config('app.name', 'BIS') }} · {{ __('Portal Nasabah') }}</span>
                    <span>{{ __('Data kewajiban mengikuti catatan core banking.') }}</span>
                </div>
            </footer>
        </div>

        <livewire:pin-lock />

        <x-ui.sonner />
        <x-ui.sonner-flash />
    </body>
</html>
