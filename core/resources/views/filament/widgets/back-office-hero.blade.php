<div class="bis-card">
    <div class="relative overflow-hidden bg-bis-ink px-5 py-6 text-white sm:px-7 sm:py-7">
        <div class="pointer-events-none absolute -end-16 -top-24 h-56 w-56 rounded-full bg-bis-lime/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-28 start-1/3 h-48 w-48 rounded-full bg-bis-sky/10 blur-3xl"></div>

        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="bis-eyebrow text-white/45">{{ $date }}</p>
                <h2 class="mt-2 text-xl font-bold tracking-tight text-white sm:text-2xl">
                    {{ $greeting }}, {{ $userName }}
                </h2>
                <p class="mt-1.5 max-w-xl text-sm text-white/60">
                    Ringkasan operasional dan pintasan kerja sesuai peran Anda.
                </p>
            </div>

            <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-bis-lime/30 bg-bis-lime/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-bis-lime">
                <span class="h-1.5 w-1.5 rounded-full bg-bis-lime"></span>
                {{ $roleLabel }}
            </span>
        </div>
    </div>

    @if (count($shortcuts) > 0)
        <div class="grid gap-2.5 p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-3">
            @foreach ($shortcuts as $shortcut)
                <a
                    href="{{ $shortcut['url'] }}"
                    class="group flex items-center gap-3 rounded-xl border border-bis-line bg-white p-3 transition hover:border-bis-ink/20 hover:bg-bis-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-bis-ink"
                >
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-bis-paper text-bis-ink transition group-hover:bg-bis-lime">
                        <x-filament::icon :icon="$shortcut['icon']" class="h-4 w-4" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-bis-ink">{{ $shortcut['label'] }}</span>
                        <span class="block truncate text-xs text-bis-muted-foreground">{{ $shortcut['description'] }}</span>
                    </span>
                    <x-filament::icon
                        icon="heroicon-m-arrow-right"
                        class="h-4 w-4 shrink-0 text-bis-muted-foreground transition group-hover:translate-x-0.5 group-hover:text-bis-ink"
                    />
                </a>
            @endforeach
        </div>
    @endif
</div>
