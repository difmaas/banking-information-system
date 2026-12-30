<div class="bis-card">
    <div class="bis-card-body flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <p class="bis-eyebrow">{{ $date }}</p>
            <h2 class="mt-1.5 text-lg font-semibold tracking-tight text-bis-ink sm:text-xl">
                {{ $greeting }}, {{ $userName }}
            </h2>
            <p class="mt-1 max-w-xl text-sm text-bis-muted-foreground">
                Ringkasan operasional dan pintasan kerja sesuai peran Anda.
            </p>
        </div>

        <span class="bis-pill bis-pill-neutral w-fit shrink-0">{{ $roleLabel }}</span>
    </div>

    @if (count($shortcuts) > 0)
        <div class="border-t border-bis-line px-4 py-4 sm:px-5">
            <p class="bis-label">{{ __('Pintasan kerja') }}</p>
            <div class="mt-2 grid gap-x-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($shortcuts as $shortcut)
                    <a
                        href="{{ $shortcut['url'] }}"
                        class="group flex flex-col gap-0.5 border-b border-bis-line-soft py-2.5 outline-none focus-visible:ring-2 focus-visible:ring-bis-accent/40"
                    >
                        <span class="text-sm font-medium text-bis-ink underline-offset-4 group-hover:underline">{{ $shortcut['label'] }}</span>
                        <span class="text-xs text-bis-muted-foreground">{{ $shortcut['description'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
