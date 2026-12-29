@props([
    'eyebrow' => null,
    'title',
    'description' => null,
])

<div {{ $attributes->class('bis-card px-5 py-4 sm:px-6 sm:py-5') }}>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            @if ($eyebrow)
                <p class="bis-eyebrow">{{ $eyebrow }}</p>
            @endif

            <h2 class="mt-1 text-lg font-bold tracking-tight text-bis-ink sm:text-xl">{{ $title }}</h2>

            @if ($description)
                <p class="mt-1 max-w-2xl text-sm text-bis-muted-foreground">{{ $description }}</p>
            @endif
        </div>

        @if (isset($actions))
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                {{ $actions }}
            </div>
        @endif
    </div>
</div>
